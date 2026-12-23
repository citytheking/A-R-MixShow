<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<div id="edit-mixtape-modal" class="modal edit-modal">
	<div class="modal-content">
		<span class="close-button">&times;</span>
		<h2>Edit Mixtape</h2>
		<div id="edit-mixtape-form-container">
			<form id="edit-mixtape-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editmixtape"; ?>" enctype="multipart/form-data">
				<input type="hidden" name="edit_id" id="mixtape_edit_id" value="">
				<label>New Mixtape Title <input type="text" name="new_name" id="new_name" placeholder="New Mixtape Title"></label><br/>
				<label>New Mixtape Description <textarea maxlength="1000" name="new_description" id="new_description" placeholder="New Mixtape Description"></textarea></label><br/>
				<button name="edit_mixtape" type="submit">Submit Edit</button>
				<span class="form-message" id="edit-mixtape-message"></span>
			</form>
		</div>
	</div>
</div>

<div id="mixtape-timestamp-modal" class="modal edit-modal">
	<div class="modal-content">
		<div id="mixtape-timestamp-list-container">
			<h3>Mixtape Timestamps</h3>
			<ul id="mixtape-timestamp-list">
				<?php
				try {
					$timestampStmt = $pdo->query('SELECT id, postid, timestamp, note FROM timestamps ORDER BY postid ASC, timestamp ASC, id ASC');
					$timestampRows = $timestampStmt->fetchAll(PDO::FETCH_ASSOC);
					if ($timestampRows) {
						foreach ($timestampRows as $tsRow) {
							echo '<li class="mixtape-timestamp-item" data-id="' . (int)($tsRow['id'] ?? 0) . '" data-postid="' . htmlspecialchars($tsRow['postid'] ?? '', ENT_QUOTES) . '" data-timestamp="' . htmlspecialchars($tsRow['timestamp'] ?? '', ENT_QUOTES) . '" data-note="' . htmlspecialchars($tsRow['note'] ?? '', ENT_QUOTES) . '"><strong>' . htmlspecialchars($tsRow['timestamp'] ?? '') . '</strong> - ' . htmlspecialchars($tsRow['note'] ?? '') . ' <img class="edit-time-stamp-button edit-timestamp-button" data-id="' . (int)($tsRow['id'] ?? 0) . '" src="images/buttons/edit-button.png" alt="Edit Timestamp Button"> <img class="delete-timestamp-button" data-id="' . (int)($tsRow['id'] ?? 0) . '" src="images/buttons/trash-button.png" alt="Delete Timestamp Button"></li>';
						}
					} else {
						echo '<li class="mixtape-timestamp-empty">No timestamps saved.</li>';
					}
				} catch (Exception $e) {
					echo '<li class="mixtape-timestamp-empty">Unable to load timestamps.</li>';
				}
				?>
			</ul>
            
		</div>
		<span class="close-button" id="close-mixtape-timestamp-modal">&times;</span>
		<h2>Add Mixtape Timestamp</h2>
		<div id="mixtape-timestamp-form-container">
			<form id="mixtape-timestamp-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=mixtapetimestamp"; ?>">
				<input type="hidden" name="timestamp_id" id="mixtape_timestamp_id" value="">
				<input type="hidden" name="timestamp_form_mode" id="mixtape_timestamp_form_mode" value="add">
				<input type="hidden" name="mixtape_postid" id="mixtape_timestamp_postid" value="">
				<label for="mixtape_timestamp_hours">Timestamp hours:</label>
				<input type="number" name="mixtape_timestamp_hours" id="mixtape_timestamp_hours" min="0" max="60" step="1" placeholder="HH" required>
				<span>:</span>
				<label for="mixtape_timestamp_minutes">Minutes:</label>
				<input type="number" name="mixtape_timestamp_minutes" id="mixtape_timestamp_minutes" min="0" max="60" step="1" placeholder="MM" required>
				<span>:</span>
				<label for="mixtape_timestamp_seconds">Seconds:</label>
				<input type="number" name="mixtape_timestamp_seconds" id="mixtape_timestamp_seconds" min="0" max="60" step="1" placeholder="SS" required><br/>
				<label for="mixtape_timestamp_note">Timestamp note:</label>
				<textarea maxlength="1000" name="mixtape_timestamp_note" id="mixtape_timestamp_note" placeholder="Note" required></textarea><br/>
				<button id="save-mixtape-timestamp-button" name="save_mixtape_timestamp" type="submit">Save Timestamp</button>
				<button type="button" id="cancel-mixtape-timestamp-edit" style="display:none;">Cancel Edit</button>
				<span class="form-message" id="mixtape-timestamp-message"></span>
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
		$('#mixtape_timestamp_id').val('');
		$('#mixtape_timestamp_form_mode').val('add');
		$('#save-mixtape-timestamp-button').text('Save Timestamp');
		$('#cancel-mixtape-timestamp-edit').hide();
	}

	function createmixtapeeditForm(mixtapeId, currentTitle, currentDescription) {
		$('#edit-mixtape-form-container').html(
			'<form method="POST" class="edit-form" id="edit-form-' + mixtapeId + '">' +
			//'<button type="button" class="cancel-mixtape-edit-button" data-id="' + mixtapeId + '">x</button>' +
			'<label>New Mixtape Title <input type="text" name="new_mixtape_title" placeholder="New Title"></label><br/>' +
			'<label>New Mixtape Description <textarea maxlength="1000" name="new_mixtape_description" placeholder="New Description"></textarea></label><br/>' +
			'<span>New Mixtape Art:</span><br/>' +
			'<div id="new-mixtape-art-dropzone-' + mixtapeId + '" class="dropzone"></div><br/>' +
			'<span>New Mixtape File:</span><br/>' +
			'<div id="new-mixtape-file-dropzone-' + mixtapeId + '" class="dropzone"></div><br/>' +
			'<input type="hidden" name="edit_id" id="mixtape_edit_id" value="' + mixtapeId + '">' +
			'<button class="submit-edit-button" name="edit_mixtape" data-id="' + mixtapeId + '">Submit Edit</button>' +
			'<span class="form-message" id="edit-mixtape-message"></span>' +
			'</form>'
		)
		$('#edit-mixtape-form-container [name="new_mixtape_title"]').val(currentTitle);
		$('#edit-mixtape-form-container [name="new_mixtape_description"]').val(currentDescription);
		if (typeof Dropzone !== 'undefined') {
			Dropzone.autoDiscover = false;
			var newMixtapeArtDZ = new Dropzone('#new-mixtape-art-dropzone-' + mixtapeId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'image/*' });
			var newMixtapeFileDZ = new Dropzone('#new-mixtape-file-dropzone-' + mixtapeId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'audio/*' });
			labelMixtapeDropzoneInput(newMixtapeArtDZ, 'New mixtape artwork');
			labelMixtapeDropzoneInput(newMixtapeFileDZ, 'New mixtape file');
			if (typeof setupMixtapeArtCropperForDropzone === 'function') {
				setupMixtapeArtCropperForDropzone(newMixtapeArtDZ);
			}
		}
	};
	function labelMixtapeDropzoneInput(dz, name) {
		function labelInput() {
			var input = dz.hiddenFileInput;
			if (!input) return;
			input.setAttribute('aria-label', name);
			input.addEventListener('change', function() { setTimeout(labelInput, 0); }, { once: true });
		}
		labelInput();
	}
	$(document).ready(function() {
		if (typeof mixtapeDZ !== 'undefined') labelMixtapeDropzoneInput(mixtapeDZ, 'Mixtape file');
		if (typeof mixtapeArtDZ !== 'undefined') labelMixtapeDropzoneInput(mixtapeArtDZ, 'Mixtape artwork');
		$(document).on('click', '.edit-mixtape-button', function() {
			var mixtapeId = $(this).data('id');
			var currentTitle = $('.mixtape-item-title[data-id="' + mixtapeId + '"]').text().trim();
			var currentDescription = $('.mixtape-item-description[data-id="' + mixtapeId + '"]').text().trim();
			createmixtapeeditForm(mixtapeId, currentTitle, currentDescription);
			$('#edit-mixtape-modal').css('display', 'flex');
		});
		$(document).on('click', '.cancel-mixtape-edit-button', function() {
			 var thisId = $(this).data('id');
			$('#edit-form-' + thisId).remove();
			$(this).remove();
			$('#edit-mixtape-modal').css('display', 'none');
		});
		$(document).on('submit', '#edit-mixtape-form', function(e) {
			e.preventDefault();
			var formData = $(this).serialize();
			$.ajax({
				type: 'POST',
				url: 'php/gas/gas-mixtapes-functions.php',
				data: formData,
				success: function(response) {
					// Handle success, maybe update the mixtape list or show a message
					urlParams.set('a', '#mixtapes');
					urlParams.set('i', '#mixtape-edit-message');
					urlParams.set('m', response);
					// 3. Assign it back to window.location to reload the page
					window.location.search = urlParams.toString();
				},
				error: function(xhr, status, error) {
					console.error("AJAX Error: " + status + " - " + error);
					console.error("Response Text: " + xhr.responseText);
					$('#edit-mixtape-message').html(xhr.responseText + '<br/>' + error);
				}
			});
		});

		$(document).on('click', '.add-mixtape-timestamp-button', function() {
			var postid = $(this).data('postid') || '';
			var mixtapeTitle = $(this).data('title') || '';
			resetTimestampFormMode();
			$('#mixtape_timestamp_postid').val(postid);
			$('#mixtape_timestamp_hours').val('');
			$('#mixtape_timestamp_minutes').val('');
			$('#mixtape_timestamp_seconds').val('');
			$('#mixtape_timestamp_note').val('');
			$('#mixtape-timestamp-message').html('');

			var shownCount = 0;
			$('#mixtape-timestamp-list .mixtape-timestamp-item').each(function() {
				if ($(this).data('postid') == postid) {
					$(this).show();
					shownCount++;
				} else {
					$(this).hide();
				}
			});
			if (shownCount === 0) {
				if (!$('#mixtape-timestamp-list .mixtape-timestamp-empty').length) {
					$('#mixtape-timestamp-list').append('<li class="mixtape-timestamp-empty">No timestamps saved for this mixtape.</li>');
				}
				$('#mixtape-timestamp-list .mixtape-timestamp-empty').show();
			} else {
				$('#mixtape-timestamp-list .mixtape-timestamp-empty').hide();
			}

			$('#mixtape-timestamp-modal h2').text('Add Mixtape Timestamp' + (mixtapeTitle ? ' - ' + mixtapeTitle : ''));
			$('#mixtape-timestamp-modal').css('display', 'flex');
		});

		$(document).on('click', '.edit-timestamp-button', function() {
			var timestampId = $(this).data('id');
			var $row = $('#mixtape-timestamp-list .mixtape-timestamp-item[data-id="' + timestampId + '"]');
			if (!$row.length) return;

			var rowPostid = $row.data('postid') || '';
			var ts = parseTimestampParts($row.data('timestamp'));

			$('#mixtape_timestamp_form_mode').val('edit');
			$('#mixtape_timestamp_id').val(timestampId);
			$('#mixtape_timestamp_postid').val(rowPostid);
			$('#mixtape_timestamp_hours').val(ts.h);
			$('#mixtape_timestamp_minutes').val(ts.m);
			$('#mixtape_timestamp_seconds').val(ts.s);
			$('#mixtape_timestamp_note').val($row.data('note') || '');
			$('#mixtape-timestamp-message').html('');
			$('#save-mixtape-timestamp-button').text('Save Edit');
			$('#cancel-mixtape-timestamp-edit').show();
			$('#mixtape-timestamp-modal h2').text('Edit Mixtape Timestamp');
		});

		$(document).on('click', '#cancel-mixtape-timestamp-edit', function() {
			resetTimestampFormMode();
			$('#mixtape_timestamp_hours').val('');
			$('#mixtape_timestamp_minutes').val('');
			$('#mixtape_timestamp_seconds').val('');
			$('#mixtape_timestamp_note').val('');
			$('#mixtape-timestamp-message').html('');
		});

		$(document).on('click', '.delete-timestamp-button', function() {
			var timestampId = $(this).data('id');
			if (!confirm('Delete this timestamp?')) {
				return;
			}
			$.ajax({
				type: 'POST',
				url: 'php/gas/gas-mixtapes-functions.php',
				data: { timestamp_id: timestampId, delete_mixtape_timestamp: 1 },
				success: function(response) {
					urlParams.set('a', '#mixtapes');
					urlParams.set('i', '#mixtape-timestamp-message');
					urlParams.set('m', response);
					window.location.search = urlParams.toString();
				},
				error: function(xhr, status, error) {
					console.error("AJAX Error: " + status + " - " + error);
					console.error("Response Text: " + xhr.responseText);
					$('#mixtape-timestamp-message').html(xhr.responseText + '<br/>' + error);
				}
			});
		});

		$(document).on('click', '#close-mixtape-timestamp-modal', function() {
			$('#mixtape-timestamp-modal').css('display', 'none');
		});

		$(document).on('submit', '#mixtape-timestamp-form', function(e) {
			e.preventDefault();
			var formData = $(this).serialize();
			$.ajax({
				type: 'POST',
				url: 'php/gas/gas-mixtapes-functions.php',
				data: formData + ( ($('#mixtape_timestamp_form_mode').val() === 'edit') ? '&edit_mixtape_timestamp=1' : '&save_mixtape_timestamp=1' ),
				success: function(response) {
					// Handle success, maybe update the mixtape list or show a message
					urlParams.set('a', '#mixtapes');
					urlParams.set('i', '#mixtape-timestamp-message');
					urlParams.set('m', response);
					// 3. Assign it back to window.location to reload the page
					window.location.search = urlParams.toString();
					$('#mixtape-timestamp-message').html(response);
				},
				error: function(xhr, status, error) {
					console.error("AJAX Error: " + status + " - " + error);
					console.error("Response Text: " + xhr.responseText);
					$('#mixtape-timestamp-message').html(xhr.responseText + '<br/>' + error);
				}
			});
		});
	});

</script>

<!-- Mixtape Management Page -->
<div class="page" id="mixtapes-management-page">             
	<form class="edit-section upload-form" id="mixtape-upload-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=uploadmixtape"; ?>" enctype="multipart/form-data">
		<h2>Mixtapes</h2>
		<label>Mixtape Title <input class="form-text-input upload-form-input" type="text" name="title" placeholder="Mixtape Title" required></label><br/>
		<label>Mixtape Description <textarea class="form-text-input upload-form-input" maxlength="1000" name="description" placeholder="Mixtape Description" required></textarea></label><br/>
		<div id="mixtape-upload-timestamps-section">
			<div class="upload-form-label" style="display:block; margin-bottom:.35rem;">Timestamps (optional)</div>
			<div class="mixtape-upload-timestamp-row upload-form-timestamps" style="display:flex; gap:.35rem; align-items:center; flex-wrap:wrap; margin-bottom:.5rem;">
				<label>Hours <input type="number" name="upload_timestamp_hours[]" min="0" max="60" step="1" placeholder="HH" style="width:72px;"></label>
				<span>:</span>
				<label>Minutes <input type="number" name="upload_timestamp_minutes[]" min="0" max="60" step="1" placeholder="MM" style="width:72px;"></label>
				<span>:</span>
				<label>Seconds <input type="number" name="upload_timestamp_seconds[]" min="0" max="60" step="1" placeholder="SS" style="width:72px;"></label>
				<label style="flex:1; min-width:220px;">Timestamp note <input class="form-text-input" type="text" name="upload_timestamp_note[]" maxlength="1000" placeholder="Timestamp note" style="width:100%;"></label>
				<button type="button" class="remove-upload-timestamp-row" style="display:none;">Remove</button>
			</div>
			<button type="button" id="add-mixtape-upload-timestamp-row">+ Add Timestamp</button>
		</div><br/>
		Mixtape File: <br/>
		<div id="mixtape-dropzone" class="dropzone upload-form-dropzone"></div>
		Mixtape Art: <br/>
		<div id="mixtape-art-dropzone" class="dropzone upload-form-dropzone"></div>
		<button name="mixtapes_upload" type="submit">Upload Mixtape</button>
		<span class="form-message upload-form-message" id="mixtape-upload-message"></span>
	</form>

	<div id="mixtape-art-cropper-modal" class="cropper-modal-overlay" style="display:none;">
		<div class="cropper-wrapper">
			<img id="mixtape-art-image-to-crop" src="" alt="Mixtape Art Source">
		</div>
		<div style="display:flex; gap:.5rem; align-items:center; justify-content:center;">
			<button type="button" id="mixtape-art-crop-cancel" class="crop-btn" style="background:#666;">Cancel</button>
			<button type="button" id="mixtape-art-crop-confirm" class="crop-btn">Confirm Square Crop</button>
		</div>
	</div>

	<form class="edit-section edit-form" id="mixtape-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editmixtape"; ?>" enctype="multipart/form-data">
		<?php
		$stmt = $pdo->query('SELECT id, title, description, filepath, cover_art, position, postid FROM mixtapes ORDER BY position ASC, id ASC');
		$mixtapes = $stmt->fetchAll(PDO::FETCH_ASSOC);
		if ($mixtapes) {
			foreach ($mixtapes as $mixtape) {
				echo '<div data-id="' . $mixtape['id'] . '" data-postid="' . htmlspecialchars($mixtape['postid'] ) . '" class="gas-mixtape-item gas-list-item"><img data-id="' . $mixtape['id'] . '" class="mixtape-item-art gas-item-art" src="' . htmlspecialchars($mixtape['cover_art'] ?? 'images/logo.png') . '" alt="Mixtape Art"><span data-id="' . $mixtape['id'] . '" class="mixtape-item-title gas-item-title">' . htmlspecialchars($mixtape['title']) . '</span><input aria-label="Select mixtape: ' . htmlspecialchars($mixtape['title'], ENT_QUOTES, 'UTF-8') . '" class="gas-item-checkbox" data-id="' . $mixtape['id'] . '" type="checkbox" name="mixtape_ids[]" value="' . $mixtape['id'] . '"><img type="button" class="edit-mixtape-button gas-item-button gas-edit-button" data-id="' . $mixtape['id'] . '" src="images/buttons/edit-button.png" alt="Edit Button"><img type="button" class="add-mixtape-timestamp-button gas-item-button gas-timestamp-button" data-id="' . $mixtape['id'] . '" data-postid="' . htmlspecialchars($mixtape['postid']) . '" data-title="' . htmlspecialchars($mixtape['title']) . '" src="images/buttons/timestamp-button.png" alt="Timestamps Button">';
				if (!empty($mixtape['filepath'])) {
					echo '<a class="gas-download-button" href="' . htmlspecialchars($mixtape['filepath'], ENT_QUOTES, 'UTF-8') . '" download title="Download mixtape"><img src="images/buttons/download-button.png" onerror="this.onerror=null;this.src=&quot;images/buttons/download-fallback.svg&quot;" alt="Download mixtape"></a>';
				}
				echo '<br/><span class="mixtape-item-description" data-id="' . $mixtape['id'] . '">' . htmlspecialchars($mixtape['description'] ?? '') . '</span></div>';
			}
		} else {
			echo 'No mixtapes found.<br/>';
		}
		?>
		<input type="hidden" id="edit_id" name="edit_id" value="">
		<input type="hidden" id="mixtape-order" name="mixtape_order">
			<?php if (isset($mixtapereorderMessage)) {
			echo '<span class="form-message">' . $mixtapereorderMessage . '</span><br/>';
		} ?>
		<img id="deletemixtapes" class="delete-button" name="deletemixtapes" value="1" type="submit" src="images/buttons/trash-button.png" alt="Delete Button">
		<!--<button id="catalogmixtapes" name="catalogmixtapes" value="1" type="submit">Catalog Selected Mixtapes</button>-->
		<!--<button name="mixtapes_edit" type="submit">Edit Mixtape</button>-->
		<span class="form-message" id="mixtape-edit-message"></span>
	</form>
</div>

<style>
	#mixtape-art-cropper-modal.cropper-modal-overlay{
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
	#mixtape-art-cropper-modal .cropper-wrapper{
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
	#mixtape-art-cropper-modal .cropper-wrapper img{
		display:block;
		max-width:100%;
		max-height:70vh;
	}
	#mixtape-art-cropper-modal .crop-btn{
		display:inline-block;
		border:none;
		color:#fff;
		background:#2b6cb0;
		padding:.6rem 1rem;
		border-radius:6px;
		cursor:pointer;
		font-weight:600;
	}
	#mixtape-art-cropper-modal .cropper-wrapper + div{ flex-shrink:0; flex-wrap:wrap; }
</style>

<script>
	var mixtapeArtCropper = null;
	var activeMixtapeArtCrop = null;

	function destroyMixtapeArtCropper(){
		if (mixtapeArtCropper) {
			try { mixtapeArtCropper.destroy(); } catch (e) {}
			mixtapeArtCropper = null;
		}
	}

	function hideMixtapeArtCropperModal(){
		activeMixtapeArtCrop = null;
		destroyMixtapeArtCropper();
		$('#mixtape-art-cropper-modal').hide();
		$('#mixtape-art-crop-confirm').prop('disabled', false);
	}

	function cancelMixtapeArtCrop(){
		var active = activeMixtapeArtCrop;
		hideMixtapeArtCropperModal();
		if (active && active.dz.files.indexOf(active.file) !== -1) {
			active.dz.removeFile(active.file);
		}
	}

	function setupMixtapeArtCropperForDropzone(dz){
		if (!dz || dz._mixtapeArtCropSetup) return;
		if (typeof Cropper === 'undefined') {
			console.warn('Cropper.js not available; skipping square crop for mixtape art.');
			return;
		}
		dz._mixtapeArtCropSetup = true;

		dz.on('addedfile', function(file){
			if (dz._suppressMixtapeArtCrop) {
				dz._suppressMixtapeArtCrop = false;
				return;
			}

			if (activeMixtapeArtCrop) cancelMixtapeArtCrop();
			var active = activeMixtapeArtCrop = { dz: dz, file: file };
			$('#mixtape-art-crop-confirm').prop('disabled', true);
			$('#mixtape-art-cropper-modal').css('display', 'flex');
			var reader = new FileReader();
			reader.onload = function(evt){
				if (activeMixtapeArtCrop !== active) return;
				if (!document.documentElement.contains(dz.element) || dz.files.indexOf(file) === -1) {
					cancelMixtapeArtCrop();
					return;
				}
				$('#mixtape-art-image-to-crop').attr('src', evt.target.result);
				destroyMixtapeArtCropper();
				mixtapeArtCropper = new Cropper(document.getElementById('mixtape-art-image-to-crop'), {
					aspectRatio: 1,
					viewMode: 1,
					autoCropArea: 1,
					responsive: true,
					background: false
				});
				$('#mixtape-art-crop-confirm').prop('disabled', false);
			};
			reader.onerror = function(){
				if (activeMixtapeArtCrop === active) console.error('Unable to read mixtape artwork. Cancel and try again.');
			};
			reader.readAsDataURL(file);
		});
		dz.on('removedfile', function(file){
			if (activeMixtapeArtCrop && activeMixtapeArtCrop.dz === dz && activeMixtapeArtCrop.file === file) {
				hideMixtapeArtCropperModal();
			}
		});
	}

	$(document).on('click', '#mixtape-art-crop-cancel', cancelMixtapeArtCrop);
	$(document).on('click', '#mixtape-art-crop-confirm', function(){
		var active = activeMixtapeArtCrop;
		if (!active || !mixtapeArtCropper) return;
		var $btn = $(this).prop('disabled', true);

		try {
			var canvas = mixtapeArtCropper.getCroppedCanvas({ width: 1200, height: 1200 });
			if (!canvas) {
				$btn.prop('disabled', false);
				return;
			}
			canvas.toBlob(function(blob){
				if (activeMixtapeArtCrop !== active) return;
				if (!document.documentElement.contains(active.dz.element) || active.dz.files.indexOf(active.file) === -1) {
					cancelMixtapeArtCrop();
					return;
				}
				if (!blob) {
					$btn.prop('disabled', false);
					return;
				}
				var croppedFile = new File([blob], 'mixtape_art_' + Date.now() + '.png', { type: 'image/png' });
				hideMixtapeArtCropperModal();
				active.dz.removeFile(active.file);
				active.dz._suppressMixtapeArtCrop = true;
				try {
					active.dz.addFile(croppedFile);
				} finally {
					active.dz._suppressMixtapeArtCrop = false;
				}
			}, 'image/png');
		} catch (e) {
			console.error('Mixtape art crop failed:', e);
			$btn.prop('disabled', false);
		}
	});

	$(document).on('submit', '#mixtape-edit-form', function(e) {
		e.preventDefault();
		var formData = $(this).serialize();
		$.ajax({
			type: 'POST',
			url: 'php/gas/gas-mixtapes-functions.php',
			data: formData,
			success: function(response) {
				// Handle success, maybe update the mixtape list or show a message
				urlParams.set('a', '#mixtapes');
				urlParams.set('i', '#mixtape-edit-message');
				urlParams.set('m', response);
				// 3. Assign it back to window.location to reload the page
				window.location.search = urlParams.toString();
			},
			error: function(xhr, status, error) {
				console.error("AJAX Error: " + status + " - " + error);
				console.error("Response Text: " + xhr.responseText);
				$('#mixtape-edit-message').html(xhr.responseText + '<br/>' + error);
			}
		});
	});
	$('#mixtape-upload-form').on('submit', function(e){
		e.preventDefault();
		var form = this;
		var fd = new FormData(form);
		if (mixtapeDZ.getAcceptedFiles().length > 0) {
			fd.append('mixtapes_upload', mixtapeDZ.getAcceptedFiles()[0], mixtapeDZ.getAcceptedFiles()[0].name);
		}
		if (mixtapeArtDZ.getAcceptedFiles().length > 0) {
			fd.append('mixtape_art', mixtapeArtDZ.getAcceptedFiles()[0], mixtapeArtDZ.getAcceptedFiles()[0].name);
		}
		// show progress UI for mixtape file
		ensureProgressBar('#mixtape-dropzone');
		ensureProgressBar('#mixtape-art-dropzone');

		// Submit via jQuery AJAX to mixtapes-functions.php and surface server response in-place
		$.ajax({
			url: 'php/gas/gas-mixtapes-functions.php',
			type: 'POST',
			data: fd,
			contentType: false,
			processData: false,
			xhr: function() {
				var xhr = new window.XMLHttpRequest();
				xhr.upload.addEventListener('progress', function(evt){
					if (evt.lengthComputable) {
						var percent = (evt.loaded / evt.total) * 100;
						updateProgressBar('#mixtape-dropzone', percent);
						updateProgressBar('#mixtape-art-dropzone', percent);
					}
				}, false);
				return xhr;
			},
			beforeSend: function(){
				updateProgressBar('#mixtape-dropzone', 1);
				updateProgressBar('#mixtape-art-dropzone', 1);
			},
			success: function(responseText){
				updateProgressBar('#mixtape-dropzone', 100);
				updateProgressBar('#mixtape-art-dropzone', 100);
				// replace the form with the server-rendered response so admin validation/messages appear
				urlParams.set('a', '#mixtapes');
				urlParams.set('i', '#mixtape-upload-message');
				urlParams.set('m', responseText);
				// 3. Assign it back to window.location to reload the page
				window.location.search = urlParams.toString();
			},
			error: function(xhr, status, err){
				console.error('Upload error:', status, err, xhr.responseText);
				$('#mixtape-upload-message').html(xhr.responseText + '<br/>' + err);
			}
		});
	});
	$(document).on('click', '#add-mixtape-upload-timestamp-row', function(){
		var $first = $('#mixtape-upload-timestamps-section .mixtape-upload-timestamp-row').first();
		var $clone = $first.clone();
		$clone.find('input').val('');
		$clone.find('.remove-upload-timestamp-row').show();
		$(this).before($clone);
	});

	$(document).on('click', '.remove-upload-timestamp-row', function(){
		$(this).closest('.mixtape-upload-timestamp-row').remove();
	});
	$('#mixtapes-management-page').on('click', '#deletemixtapes', function(e){
		e.preventDefault();
        /*
		if (!confirm('Are you sure you want to delete the selected mixtapes? This action cannot be undone.')) {
			return;
		}*/
		var formData = $('#mixtape-edit-form').serialize();
		$.ajax({
			type: 'POST',
			url: 'php/gas/gas-mixtapes-functions.php',
			data: formData + '&deletemixtapes=1',
			success: function(response) {
				// Handle success, maybe update the mixtape list or show a message
				alert('Selected mixtapes deleted successfully.');
				urlParams.set('a', '#mixtapes');
				urlParams.set('i', '#mixtape-edit-message');
				urlParams.set('m', response);
				// 3. Assign it back to window.location to reload the page
				window.location.search = urlParams.toString();
			},
			error: function(xhr, status, error) {
				console.error("AJAX Error: " + status + " - " + error);
				console.error("Response Text: " + xhr.responseText);
				$('#mixtape-edit-message').html(xhr.responseText + '<br/>' + error);
			}
		});
	});
	$('#mixtapes-management-page').on('click', '#catalogmixtapes', function(e){
		e.preventDefault();
		if (!confirm('Are you sure you want to catalog the selected mixtapes?')) {
			return;
		}
		var formData = $('#mixtape-edit-form').serialize();
		$.ajax({
			type: 'POST',
			url: 'php/gas/gas-mixtapes-functions.php',
			data: formData + '&catalogmixtapes=1',
			success: function(response) {
				// Handle success, maybe update the mixtape list or show a message
				urlParams.set('a', '#catalog');
				urlParams.set('i', '#mixtape-edit-message');
				urlParams.set('m', 'response');
				// 3. Assign it back to window.location to reload the page
				window.location.search = urlParams.toString();
			},
			error: function(xhr, status, error) {
				console.error("AJAX Error: " + status + " - " + error);
				console.error("Response Text: " + xhr.responseText);
				$('#mixtape-edit-message').html(xhr.responseText + '<br/>' + error);   
			}
		});
	});
</script>
