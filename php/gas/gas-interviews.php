<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<div id="edit-interview-modal" class="modal edit-modal">
	<div class="modal-content">
		<span class="close-button">&times;</span>
		<h2>Edit Interview</h2>
		<div id="edit-interview-form-container">
			<form id="edit-interview-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editinterview"; ?>" enctype="multipart/form-data">
				<input type="hidden" name="edit_id" id="interview_edit_id" value="">
				<label>New Interview Title <input type="text" name="new_name" id="new_name" placeholder="New Interview Title"></label><br/>
				<label>New Interview Description <textarea maxlength="1000" name="new_description" id="new_description" placeholder="New Interview Description"></textarea></label><br/>
				<button name="edit_interview" type="submit">Submit Edit</button>
				<span class="form-message" id="edit-interview-message"></span>
			</form>
		</div>
	</div>
</div>

<div id="interview-timestamp-modal" class="modal edit-modal">
	<div class="modal-content">
		<div id="interview-timestamp-list-container">
			<h3>Interview Timestamps</h3>
			<ul id="interview-timestamp-list">
				<?php
				try {
					$timestampStmt = $pdo->query('SELECT id, postid, timestamp, note FROM timestamps ORDER BY postid ASC, timestamp ASC, id ASC');
					$timestampRows = $timestampStmt->fetchAll(PDO::FETCH_ASSOC);
					if ($timestampRows) {
						foreach ($timestampRows as $tsRow) {
							echo '<li class="interview-timestamp-item" data-id="' . (int)($tsRow['id'] ?? 0) . '" data-postid="' . htmlspecialchars($tsRow['postid'] ?? '', ENT_QUOTES) . '" data-timestamp="' . htmlspecialchars($tsRow['timestamp'] ?? '', ENT_QUOTES) . '" data-note="' . htmlspecialchars($tsRow['note'] ?? '', ENT_QUOTES) . '"><strong>' . htmlspecialchars($tsRow['timestamp'] ?? '') . '</strong> - ' . htmlspecialchars($tsRow['note'] ?? '') . ' <img class="edit-time-stamp-button edit-timestamp-button" data-id="' . (int)($tsRow['id'] ?? 0) . '" src="images/buttons/edit-button.png" alt="Edit Timestamp Button"> <img class="delete-timestamp-button" data-id="' . (int)($tsRow['id'] ?? 0) . '" src="images/buttons/trash-button.png" alt="Delete Timestamp Button"></li>';
						}
					} else {
						echo '<li class="interview-timestamp-empty">No timestamps saved.</li>';
					}
				} catch (Exception $e) {
					echo '<li class="interview-timestamp-empty">Unable to load timestamps.</li>';
				}
				?>
			</ul>
            
		</div>
		<span class="close-button" id="close-interview-timestamp-modal">&times;</span>
		<h2>Add Interview Timestamp</h2>
		<div id="interview-timestamp-form-container">
			<form id="interview-timestamp-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=interviewtimestamp"; ?>">
				<input type="hidden" name="timestamp_id" id="interview_timestamp_id" value="">
				<input type="hidden" name="timestamp_form_mode" id="interview_timestamp_form_mode" value="add">
				<input type="hidden" name="interview_postid" id="interview_timestamp_postid" value="">
				<label for="interview_timestamp_hours">Timestamp hours:</label>
				<input type="number" name="interview_timestamp_hours" id="interview_timestamp_hours" min="0" max="60" step="1" placeholder="HH" required>
				<span>:</span>
				<label for="interview_timestamp_minutes">Minutes:</label>
				<input type="number" name="interview_timestamp_minutes" id="interview_timestamp_minutes" min="0" max="60" step="1" placeholder="MM" required>
				<span>:</span>
				<label for="interview_timestamp_seconds">Seconds:</label>
				<input type="number" name="interview_timestamp_seconds" id="interview_timestamp_seconds" min="0" max="60" step="1" placeholder="SS" required><br/>
				<label for="interview_timestamp_note">Timestamp note:</label>
				<textarea maxlength="1000" name="interview_timestamp_note" id="interview_timestamp_note" placeholder="Note" required></textarea><br/>
				<button id="save-interview-timestamp-button" name="save_interview_timestamp" type="submit">Save Timestamp</button>
				<button type="button" id="cancel-interview-timestamp-edit" style="display:none;">Cancel Edit</button>
				<span class="form-message" id="interview-timestamp-message"></span>
			</form>
		</div>
	</div>
</div>
<script>
	function parseTimestampParts(rawTimestamp) {
		var parts = String(rawTimestamp || '').split(':');
		if (parts.length !== 3) {
			return { h: '', m: '', s: '' };
		}
		return {
			h: parseInt(parts[0], 10) || 0,
			m: parseInt(parts[1], 10) || 0,
			s: parseInt(parts[2], 10) || 0
		};
	}

	function resetTimestampFormMode() {
		$('#interview_timestamp_id').val('');
		$('#interview_timestamp_form_mode').val('add');
		$('#save-interview-timestamp-button').text('Save Timestamp');
		$('#cancel-interview-timestamp-edit').hide();
	}

	function createintervieweditForm(interviewId, currentTitle, currentDescription) {
		$('#edit-interview-form-container').html(
			'<form method="POST" class="edit-form" id="edit-form-' + interviewId + '">' +
			//'<button type="button" class="cancel-interview-edit-button" data-id="' + interviewId + '">x</button>' +
			'<label>New Interview Title <input type="text" name="new_interview_title" placeholder="New Title"></label><br/>' +
			'<label>New Interview Description <textarea maxlength="1000" name="new_interview_description" placeholder="New Description"></textarea></label><br/>' +
			'<span>New Interview Art:</span><br/>' +
			'<div id="new-interview-art-dropzone-' + interviewId + '" class="dropzone"></div><br/>' +
			'<span>New Interview File:</span><br/>' +
			'<div id="new-interview-file-dropzone-' + interviewId + '" class="dropzone"></div><br/>' +
			'<input type="hidden" name="edit_id" id="interview_edit_id" value="' + interviewId + '">' +
			'<button class="submit-edit-button" name="edit_interview" data-id="' + interviewId + '">Submit Edit</button>' +
			'<span class="form-message" id="edit-interview-message"></span>' +
			'</form>'
		)
		$('#edit-interview-form-container [name="new_interview_title"]').val(currentTitle);
		$('#edit-interview-form-container [name="new_interview_description"]').val(currentDescription);
		if (typeof Dropzone !== 'undefined') {
			Dropzone.autoDiscover = false;
			var newInterviewArtDZ = new Dropzone('#new-interview-art-dropzone-' + interviewId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'image/*' });
			var newInterviewFileDZ = new Dropzone('#new-interview-file-dropzone-' + interviewId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'audio/*' });
			labelInterviewDropzoneInput(newInterviewArtDZ, 'New interview artwork');
			labelInterviewDropzoneInput(newInterviewFileDZ, 'New interview file');
			if (typeof setupInterviewArtCropperForDropzone === 'function') {
				setupInterviewArtCropperForDropzone(newInterviewArtDZ);
			}
		}
	};
	function labelInterviewDropzoneInput(dz, name) {
		function labelInput() {
			var input = dz.hiddenFileInput;
			if (!input) return;
			input.setAttribute('aria-label', name);
			input.addEventListener('change', function() { setTimeout(labelInput, 0); }, { once: true });
		}
		labelInput();
	}
	$(document).ready(function() {
		if (typeof interviewDZ !== 'undefined') labelInterviewDropzoneInput(interviewDZ, 'Interview file');
		if (typeof interviewArtDZ !== 'undefined') labelInterviewDropzoneInput(interviewArtDZ, 'Interview artwork');
		$(document).on('click', '.edit-interview-button', function() {
			var interviewId = $(this).data('id');
			var currentTitle = $('.interview-item-title[data-id="' + interviewId + '"]').text().trim();
			var currentDescription = $('.interview-item-description[data-id="' + interviewId + '"]').text().trim();
			createintervieweditForm(interviewId, currentTitle, currentDescription);
			$('#edit-interview-modal').css('display', 'flex');
		});
		$(document).on('click', '.cancel-interview-edit-button', function() {
			 var thisId = $(this).data('id');
			$('#edit-form-' + thisId).remove();
			$(this).remove();
			$('#edit-interview-modal').css('display', 'none');
		});
		$(document).on('submit', '#edit-interview-form', function(e) {
			e.preventDefault();
			var formData = $(this).serialize();
			$.ajax({
				type: 'POST',
				url: 'php/gas/gas-interviews-functions.php',
				data: formData,
				success: function(response) {
					// Handle success, maybe update the interview list or show a message
					urlParams.set('a', '#interviews');
					urlParams.set('i', '#interview-edit-message');
					urlParams.set('m', response);
					// 3. Assign it back to window.location to reload the page
					window.location.search = urlParams.toString();
				},
				error: function(xhr, status, error) {
					console.error("AJAX Error: " + status + " - " + error);
					console.error("Response Text: " + xhr.responseText);
					$('#edit-interview-message').html(xhr.responseText + '<br/>' + error);
				}
			});
		});

		$(document).on('click', '.add-interview-timestamp-button', function() {
			var postid = $(this).data('postid') || '';
			var interviewTitle = $(this).data('title') || '';
			resetTimestampFormMode();
			$('#interview_timestamp_postid').val(postid);
			$('#interview_timestamp_hours').val('');
			$('#interview_timestamp_minutes').val('');
			$('#interview_timestamp_seconds').val('');
			$('#interview_timestamp_note').val('');
			$('#interview-timestamp-message').html('');

			var shownCount = 0;
			$('#interview-timestamp-list .interview-timestamp-item').each(function() {
				if ($(this).data('postid') == postid) {
					$(this).show();
					shownCount++;
				} else {
					$(this).hide();
				}
			});
			if (shownCount === 0) {
				if (!$('#interview-timestamp-list .interview-timestamp-empty').length) {
					$('#interview-timestamp-list').append('<li class="interview-timestamp-empty">No timestamps saved for this interview.</li>');
				}
				$('#interview-timestamp-list .interview-timestamp-empty').show();
			} else {
				$('#interview-timestamp-list .interview-timestamp-empty').hide();
			}

			$('#interview-timestamp-modal h2').text('Add Interview Timestamp' + (interviewTitle ? ' - ' + interviewTitle : ''));
			$('#interview-timestamp-modal').css('display', 'flex');
		});

		$(document).on('click', '.edit-timestamp-button', function() {
			var timestampId = $(this).data('id');
			var $row = $('#interview-timestamp-list .interview-timestamp-item[data-id="' + timestampId + '"]');
			if (!$row.length) return;

			var rowPostid = $row.data('postid') || '';
			var ts = parseTimestampParts($row.data('timestamp'));

			$('#interview_timestamp_form_mode').val('edit');
			$('#interview_timestamp_id').val(timestampId);
			$('#interview_timestamp_postid').val(rowPostid);
			$('#interview_timestamp_hours').val(ts.h);
			$('#interview_timestamp_minutes').val(ts.m);
			$('#interview_timestamp_seconds').val(ts.s);
			$('#interview_timestamp_note').val($row.data('note') || '');
			$('#interview-timestamp-message').html('');
			$('#save-interview-timestamp-button').text('Save Edit');
			$('#cancel-interview-timestamp-edit').show();
			$('#interview-timestamp-modal h2').text('Edit Interview Timestamp');
		});

		$(document).on('click', '#cancel-interview-timestamp-edit', function() {
			resetTimestampFormMode();
			$('#interview_timestamp_hours').val('');
			$('#interview_timestamp_minutes').val('');
			$('#interview_timestamp_seconds').val('');
			$('#interview_timestamp_note').val('');
			$('#interview-timestamp-message').html('');
		});

		$(document).on('click', '.delete-timestamp-button', function() {
			var timestampId = $(this).data('id');
			if (!confirm('Delete this timestamp?')) {
				return;
			}
			$.ajax({
				type: 'POST',
				url: 'php/gas/gas-interviews-functions.php',
				data: { timestamp_id: timestampId, delete_interview_timestamp: 1 },
				success: function(response) {
					urlParams.set('a', '#interviews');
					urlParams.set('i', '#interview-timestamp-message');
					urlParams.set('m', response);
					window.location.search = urlParams.toString();
				},
				error: function(xhr, status, error) {
					console.error("AJAX Error: " + status + " - " + error);
					console.error("Response Text: " + xhr.responseText);
					$('#interview-timestamp-message').html(xhr.responseText + '<br/>' + error);
				}
			});
		});

		$(document).on('click', '#close-interview-timestamp-modal', function() {
			$('#interview-timestamp-modal').css('display', 'none');
		});

		$(document).on('submit', '#interview-timestamp-form', function(e) {
			e.preventDefault();
			var formData = $(this).serialize();
			$.ajax({
				type: 'POST',
				url: 'php/gas/gas-interviews-functions.php',
				data: formData + ( ($('#interview_timestamp_form_mode').val() === 'edit') ? '&edit_interview_timestamp=1' : '&save_interview_timestamp=1' ),
				success: function(response) {
					// Handle success, maybe update the interview list or show a message
					urlParams.set('a', '#interviews');
					urlParams.set('i', '#interview-timestamp-message');
					urlParams.set('m', response);
					// 3. Assign it back to window.location to reload the page
					window.location.search = urlParams.toString();
					$('#interview-timestamp-message').html(response);
				},
				error: function(xhr, status, error) {
					console.error("AJAX Error: " + status + " - " + error);
					console.error("Response Text: " + xhr.responseText);
					$('#interview-timestamp-message').html(xhr.responseText + '<br/>' + error);
				}
			});
		});
	});

</script>

<!-- Interview Management Page -->
<div class="page" id="interviews-management-page">             
	<form class="edit-section upload-form" id="interview-upload-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=uploadinterview"; ?>" enctype="multipart/form-data">
		<h2>Interviews</h2>
		<label>Interview Title <input class="form-text-input upload-form-input" type="text" name="title" placeholder="Interview Title" required></label><br/>
		<label>Interview Description <textarea class="form-text-input upload-form-input" maxlength="1000" name="description" placeholder="Interview Description" required></textarea></label><br/>
		<div id="interview-upload-timestamps-section">
			<div class="upload-form-label" style="display:block; margin-bottom:.35rem;">Timestamps (optional)</div>
			<div class="interview-upload-timestamp-row upload-form-timestamps" style="display:flex; gap:.35rem; align-items:center; flex-wrap:wrap; margin-bottom:.5rem;">
				<label>Hours <input type="number" name="upload_timestamp_hours[]" min="0" max="60" step="1" placeholder="HH" style="width:72px;"></label>
				<span>:</span>
				<label>Minutes <input type="number" name="upload_timestamp_minutes[]" min="0" max="60" step="1" placeholder="MM" style="width:72px;"></label>
				<span>:</span>
				<label>Seconds <input type="number" name="upload_timestamp_seconds[]" min="0" max="60" step="1" placeholder="SS" style="width:72px;"></label>
				<label style="flex:1; min-width:220px;">Timestamp note <input class="form-text-input" type="text" name="upload_timestamp_note[]" maxlength="1000" placeholder="Timestamp note" style="width:100%;"></label>
				<button type="button" class="remove-upload-timestamp-row" style="display:none;">Remove</button>
			</div>
			<button type="button" id="add-interview-upload-timestamp-row">+ Add Timestamp</button>
		</div><br/>
		Interview File: <br/>
		<div id="interview-dropzone" class="dropzone upload-form-dropzone"></div>
		Interview Art: <br/>
		<div id="interview-art-dropzone" class="dropzone upload-form-dropzone"></div>
		<button name="interviews_upload" type="submit">Upload Interview</button>
		<span class="form-message upload-form-message" id="interview-upload-message"></span>
	</form>

	<div id="interview-art-cropper-modal" class="cropper-modal-overlay" style="display:none;">
		<div class="cropper-wrapper">
			<img id="interview-art-image-to-crop" src="" alt="Interview Art Source">
		</div>
		<div style="display:flex; gap:.5rem; align-items:center; justify-content:center;">
			<button type="button" id="interview-art-crop-cancel" class="crop-btn" style="background:#666;">Cancel</button>
			<button type="button" id="interview-art-crop-confirm" class="crop-btn">Confirm Square Crop</button>
		</div>
	</div>

	<form class="edit-section edit-form" id="interview-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editinterview"; ?>" enctype="multipart/form-data">
		<?php
		$stmt = $pdo->query('SELECT id, title, description, filepath, cover_art, position, postid FROM interviews ORDER BY position ASC, id ASC');
		$interviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
		if ($interviews) {
			foreach ($interviews as $interview) {
				echo '<div data-id="' . $interview['id'] . '" data-postid="' . htmlspecialchars($interview['postid'] ) . '" class="gas-interview-item gas-list-item"><img data-id="' . $interview['id'] . '" class="interview-item-art gas-item-art" src="' . htmlspecialchars($interview['cover_art'] ?? 'images/logo.png') . '" alt="Interview Art"><span data-id="' . $interview['id'] . '" class="interview-item-title gas-item-title">' . htmlspecialchars($interview['title']) . '</span><input aria-label="Select interview: ' . htmlspecialchars($interview['title'], ENT_QUOTES, 'UTF-8') . '" class="gas-item-checkbox" data-id="' . $interview['id'] . '" type="checkbox" name="interview_ids[]" value="' . $interview['id'] . '"><img type="button" class="edit-interview-button gas-item-button gas-edit-button" data-id="' . $interview['id'] . '" src="images/buttons/edit-button.png" alt="Edit Button"><img type="button" class="add-interview-timestamp-button gas-item-button gas-timestamp-button" data-id="' . $interview['id'] . '" data-postid="' . htmlspecialchars($interview['postid']) . '" data-title="' . htmlspecialchars($interview['title']) . '" src="images/buttons/timestamp-button.png" alt="Timestamps Button">';
				if (!empty($interview['filepath'])) {
					echo '<a class="gas-download-button" href="' . htmlspecialchars($interview['filepath'], ENT_QUOTES, 'UTF-8') . '" download title="Download interview"><img src="images/buttons/download-button.png" onerror="this.onerror=null;this.src=&quot;images/buttons/download-fallback.svg&quot;" alt="Download interview"></a>';
				}
				echo '<br/><span class="interview-item-description" data-id="' . $interview['id'] . '">' . htmlspecialchars($interview['description'] ?? '') . '</span></div>';
			}
		} else {
			echo 'No interviews found.<br/>';
		}
		?>
		<input type="hidden" id="edit_id" name="edit_id" value="">
		<input type="hidden" id="interview-order" name="interview_order">
			<?php if (isset($interviewreorderMessage)) {
			echo '<span class="form-message">' . $interviewreorderMessage . '</span><br/>';
		} ?>
		<img id="deleteinterviews" class="delete-button" name="deleteinterviews" value="1" type="submit" src="images/buttons/trash-button.png" alt="Delete Button">
		<!--<button id="cataloginterviews" name="cataloginterviews" value="1" type="submit">Catalog Selected Interviews</button>-->
		<!--<button name="interviews_edit" type="submit">Edit Interview</button>-->
		<span class="form-message" id="interview-edit-message"></span>
	</form>
</div>

<style>
	#interview-art-cropper-modal.cropper-modal-overlay{
		display:none;
		position:fixed;
		inset:0;
		background:rgba(0,0,0,0.82);
		z-index:10050;
		align-items:center;
		justify-content:center;
		flex-direction:column;
		padding:1rem;
	}
	#interview-art-cropper-modal .cropper-wrapper{
		background:#fff;
		flex:0 1 auto;
		min-height:0;
		border-radius:8px;
		padding:.6rem;
		max-width:min(94vw, 820px);
		max-height:78vh;
		overflow:hidden;
		margin-bottom:.75rem;
	}
	#interview-art-cropper-modal .cropper-wrapper img{
		display:block;
		max-width:100%;
		max-height:70vh;
	}
	#interview-art-cropper-modal .crop-btn{
		display:inline-block;
		border:none;
		color:#fff;
		background:#2b6cb0;
		padding:.6rem 1rem;
		border-radius:6px;
		cursor:pointer;
		font-weight:600;
	}
	#interview-art-cropper-modal .cropper-wrapper + div{ flex-shrink:0; flex-wrap:wrap; }
</style>

<script>
	var interviewArtCropper = null;
	var activeInterviewArtCrop = null;

	function destroyInterviewArtCropper(){
		if (interviewArtCropper) {
			try { interviewArtCropper.destroy(); } catch (e) {}
			interviewArtCropper = null;
		}
	}

	function hideInterviewArtCropperModal(){
		activeInterviewArtCrop = null;
		destroyInterviewArtCropper();
		$('#interview-art-cropper-modal').hide();
		$('#interview-art-crop-confirm').prop('disabled', false);
	}

	function cancelInterviewArtCrop(){
		var active = activeInterviewArtCrop;
		hideInterviewArtCropperModal();
		if (active && active.dz.files.indexOf(active.file) !== -1) {
			active.dz.removeFile(active.file);
		}
	}

	function setupInterviewArtCropperForDropzone(dz){
		if (!dz || dz._interviewArtCropSetup) return;
		if (typeof Cropper === 'undefined') {
			console.warn('Cropper.js not available; skipping square crop for interview art.');
			return;
		}
		dz._interviewArtCropSetup = true;

		dz.on('addedfile', function(file){
			if (dz._suppressInterviewArtCrop) {
				dz._suppressInterviewArtCrop = false;
				return;
			}

			if (activeInterviewArtCrop) cancelInterviewArtCrop();
			var active = activeInterviewArtCrop = { dz: dz, file: file };
			$('#interview-art-crop-confirm').prop('disabled', true);
			$('#interview-art-cropper-modal').css('display', 'flex');
			var reader = new FileReader();
			reader.onload = function(evt){
				if (activeInterviewArtCrop !== active) return;
				if (!document.documentElement.contains(dz.element) || dz.files.indexOf(file) === -1) {
					cancelInterviewArtCrop();
					return;
				}
				$('#interview-art-image-to-crop').attr('src', evt.target.result);
				destroyInterviewArtCropper();
				interviewArtCropper = new Cropper(document.getElementById('interview-art-image-to-crop'), {
					aspectRatio: 1,
					viewMode: 1,
					autoCropArea: 1,
					responsive: true,
					background: false
				});
				$('#interview-art-crop-confirm').prop('disabled', false);
			};
			reader.onerror = function(){
				if (activeInterviewArtCrop === active) console.error('Unable to read interview artwork. Cancel and try again.');
			};
			reader.readAsDataURL(file);
		});
		dz.on('removedfile', function(file){
			if (activeInterviewArtCrop && activeInterviewArtCrop.dz === dz && activeInterviewArtCrop.file === file) {
				hideInterviewArtCropperModal();
			}
		});
	}

	$(document).on('click', '#interview-art-crop-cancel', cancelInterviewArtCrop);
	$(document).on('click', '#interview-art-crop-confirm', function(){
		var active = activeInterviewArtCrop;
		if (!active || !interviewArtCropper) return;
		var $btn = $(this).prop('disabled', true);

		try {
			var canvas = interviewArtCropper.getCroppedCanvas({ width: 1200, height: 1200 });
			if (!canvas) {
				$btn.prop('disabled', false);
				return;
			}
			canvas.toBlob(function(blob){
				if (activeInterviewArtCrop !== active) return;
				if (!document.documentElement.contains(active.dz.element) || active.dz.files.indexOf(active.file) === -1) {
					cancelInterviewArtCrop();
					return;
				}
				if (!blob) {
					$btn.prop('disabled', false);
					return;
				}
				var croppedFile = new File([blob], 'interview_art_' + Date.now() + '.png', { type: 'image/png' });
				hideInterviewArtCropperModal();
				active.dz.removeFile(active.file);
				active.dz._suppressInterviewArtCrop = true;
				try {
					active.dz.addFile(croppedFile);
				} finally {
					active.dz._suppressInterviewArtCrop = false;
				}
			}, 'image/png');
		} catch (e) {
			console.error('Interview art crop failed:', e);
			$btn.prop('disabled', false);
		}
	});

	$(document).on('submit', '#interview-edit-form', function(e) {
		e.preventDefault();
		var formData = $(this).serialize();
		$.ajax({
			type: 'POST',
			url: 'php/gas/gas-interviews-functions.php',
			data: formData,
			success: function(response) {
				// Handle success, maybe update the interview list or show a message
				urlParams.set('a', '#interviews');
				urlParams.set('i', '#interview-edit-message');
				urlParams.set('m', response);
				// 3. Assign it back to window.location to reload the page
				window.location.search = urlParams.toString();
			},
			error: function(xhr, status, error) {
				console.error("AJAX Error: " + status + " - " + error);
				console.error("Response Text: " + xhr.responseText);
				$('#interview-edit-message').html(xhr.responseText + '<br/>' + error);
			}
		});
	});
	$('#interview-upload-form').on('submit', function(e){
		e.preventDefault();
		var form = this;
		var fd = new FormData(form);
		if (interviewDZ.getAcceptedFiles().length > 0) {
			fd.append('interviews_upload', interviewDZ.getAcceptedFiles()[0], interviewDZ.getAcceptedFiles()[0].name);
		}
		if (interviewArtDZ.getAcceptedFiles().length > 0) {
			fd.append('interview_art', interviewArtDZ.getAcceptedFiles()[0], interviewArtDZ.getAcceptedFiles()[0].name);
		}
		// show progress UI for interview file
		ensureProgressBar('#interview-dropzone');
		ensureProgressBar('#interview-art-dropzone');

		// Submit via jQuery AJAX to interviews-functions.php and surface server response in-place
		$.ajax({
			url: 'php/gas/gas-interviews-functions.php',
			type: 'POST',
			data: fd,
			contentType: false,
			processData: false,
			xhr: function() {
				var xhr = new window.XMLHttpRequest();
				xhr.upload.addEventListener('progress', function(evt){
					if (evt.lengthComputable) {
						var percent = (evt.loaded / evt.total) * 100;
						updateProgressBar('#interview-dropzone', percent);
						updateProgressBar('#interview-art-dropzone', percent);
					}
				}, false);
				return xhr;
			},
			beforeSend: function(){
				updateProgressBar('#interview-dropzone', 1);
				updateProgressBar('#interview-art-dropzone', 1);
			},
			success: function(responseText){
				updateProgressBar('#interview-dropzone', 100);
				updateProgressBar('#interview-art-dropzone', 100);
				// replace the form with the server-rendered response so admin validation/messages appear
				urlParams.set('a', '#interviews');
				urlParams.set('i', '#interview-upload-message');
				urlParams.set('m', responseText);
				// 3. Assign it back to window.location to reload the page
				window.location.search = urlParams.toString();
			},
			error: function(xhr, status, err){
				console.error('Upload error:', status, err, xhr.responseText);
				$('#interview-upload-message').html(xhr.responseText + '<br/>' + err);
			}
		});
	});
	$(document).on('click', '#add-interview-upload-timestamp-row', function(){
		var $first = $('#interview-upload-timestamps-section .interview-upload-timestamp-row').first();
		var $clone = $first.clone();
		$clone.find('input').val('');
		$clone.find('.remove-upload-timestamp-row').show();
		$(this).before($clone);
	});

	$(document).on('click', '.remove-upload-timestamp-row', function(){
		$(this).closest('.interview-upload-timestamp-row').remove();
	});
	$('#interviews-management-page').on('click', '#deleteinterviews', function(e){
		e.preventDefault();
        /*
		if (!confirm('Are you sure you want to delete the selected interviews? This action cannot be undone.')) {
			return;
		}*/
		var formData = $('#interview-edit-form').serialize();
		$.ajax({
			type: 'POST',
			url: 'php/gas/gas-interviews-functions.php',
			data: formData + '&deleteinterviews=1',
			success: function(response) {
				// Handle success, maybe update the interview list or show a message
				alert('Selected interviews deleted successfully.');
				urlParams.set('a', '#interviews');
				urlParams.set('i', '#interview-edit-message');
				urlParams.set('m', response);
				// 3. Assign it back to window.location to reload the page
				window.location.search = urlParams.toString();
			},
			error: function(xhr, status, error) {
				console.error("AJAX Error: " + status + " - " + error);
				console.error("Response Text: " + xhr.responseText);
				$('#interview-edit-message').html(xhr.responseText + '<br/>' + error);
			}
		});
	});
	$('#interviews-management-page').on('click', '#cataloginterviews', function(e){
		e.preventDefault();
		if (!confirm('Are you sure you want to catalog the selected interviews?')) {
			return;
		}
		var formData = $('#interview-edit-form').serialize();
		$.ajax({
			type: 'POST',
			url: 'php/gas/gas-interviews-functions.php',
			data: formData + '&cataloginterviews=1',
			success: function(response) {
				// Handle success, maybe update the interview list or show a message
				urlParams.set('a', '#catalog');
				urlParams.set('i', '#interview-edit-message');
				urlParams.set('m', 'response');
				// 3. Assign it back to window.location to reload the page
				window.location.search = urlParams.toString();
			},
			error: function(xhr, status, error) {
				console.error("AJAX Error: " + status + " - " + error);
				console.error("Response Text: " + xhr.responseText);
				$('#interview-edit-message').html(xhr.responseText + '<br/>' + error);   
			}
		});
	});
</script>
