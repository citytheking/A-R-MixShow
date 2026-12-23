<?php
// embed-post.php
// Embed a single post by postid. 16:9 frame. Minimal, self-contained.

$postid = isset($_GET['postid']) ? trim($_GET['postid']) : '';
if ($postid === '') {
    http_response_code(400);
    echo "Missing postid";
    exit;
}

try {
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo([
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo "DB connection error";
    exit;
}

// load post
$stmt = $pdo->prepare("SELECT * FROM posts WHERE postid = :postid LIMIT 1");
$stmt->execute([':postid' => $postid]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    echo "Post not found";
    exit;
}

function esc($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function is_youtube_url($url) {
    return (strpos($url, 'youtube.com') !== false) || (strpos($url, 'youtu.be') !== false);
}
function youtube_id_from_url($url) {
    if (strpos($url, 'youtu.be/') !== false) {
        $parts = explode('youtu.be/', $url);
        $id = strtok($parts[1], '?&/');
        return $id;
    }
    $u = parse_url($url);
    if (isset($u['query'])) {
        parse_str($u['query'], $q);
        if (!empty($q['v'])) return $q['v'];
    }
    if (!empty($u['path'])) {
        $path = trim($u['path'], '/');
        $segments = explode('/', $path);
        $last = end($segments);
        if ($last) return $last;
    }
    return null;
}
function ext_of($path) {
    return strtolower(pathinfo(parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));
}

// Decide display based on type
$type = strtolower(trim($post['type'] ?? ''));

// prepare data holders
$media = null; // array('kind'=>'video'|'audio'|'youtube'|'comment','src'=>..., 'art'=>...)
if ($type === 'episode') {
    $stmt = $pdo->prepare("SELECT * FROM episodes WHERE postid = :postid LIMIT 1");
    $stmt->execute([':postid' => $postid]);
    $ep = $stmt->fetch();
    if ($ep && !empty($ep['filepath'])) {
        $fp = $ep['filepath'];
        if (is_youtube_url($fp) || is_youtube_url($post['datapath'] ?? '')) {
            $yt = is_youtube_url($fp) ? $fp : ($post['datapath'] ?? $fp);
            $id = youtube_id_from_url($yt);
            if ($id) $media = ['kind'=>'youtube', 'id'=>$id];
            else $media = ['kind'=>'video', 'src'=>$fp];
        } else {
            $ext = ext_of($fp);
            if (in_array($ext, ['mp4','webm','ogg','mov','mkv'])) {
                $media = ['kind'=>'video', 'src'=>$fp];
            } else { // audio default
                $media = ['kind'=>'audio', 'src'=>$fp];
            }
        }
    } else {
        // fallback to post datapath
        $dp = $post['datapath'] ?? '';
        if ($dp !== '') {
            if (is_youtube_url($dp)) {
                $id = youtube_id_from_url($dp);
                if ($id) $media = ['kind'=>'youtube','id'=>$id];
                else $media = ['kind'=>'video','src'=>$dp];
            } else {
                $ext = ext_of($dp);
                if (in_array($ext, ['mp4','webm','ogg','mov','mkv'])) $media = ['kind'=>'video','src'=>$dp];
                else $media = ['kind'=>'audio','src'=>$dp];
            }
        }
    }
} elseif (in_array($type, ['playlist','song','weekly','track'])) {
    $stmt = $pdo->prepare("SELECT * FROM playlist WHERE postid = :postid LIMIT 1");
    $stmt->execute([':postid' => $postid]);
    $row = $stmt->fetch();
    if ($row) {
        $media = [
            'kind' => 'audio',
            'src' => $row['songpath'] ?? ($row['song'] ?? $post['datapath'] ?? ''),
            'art' => $row['picturepath'] ?? ($row['picture'] ?? '')
        ];
    } else {
        // fallback: treat post datapath as audio
        $dp = $post['datapath'] ?? '';
        if ($dp !== '') $media = ['kind'=>'audio', 'src'=>$dp];
    }
} elseif ($type === 'comment' || $type === 'text') {
    $media = ['kind'=>'comment', 'text'=>$post['caption'] ?? ''];
} else {
    // unknown type: try to guess from datapath
    $dp = $post['datapath'] ?? '';
    if ($dp !== '') {
        if (is_youtube_url($dp)) {
            $id = youtube_id_from_url($dp);
            if ($id) $media = ['kind'=>'youtube','id'=>$id];
            else $media = ['kind'=>'video','src'=>$dp];
        } else {
            $ext = ext_of($dp);
            if (in_array($ext, ['mp4','webm','ogg','mov','mkv'])) $media = ['kind'=>'video','src'=>$dp];
            elseif (in_array($ext, ['mp3','m4a','wav','ogg'])) $media = ['kind'=>'audio','src'=>$dp];
            else $media = ['kind'=>'comment','text'=>$post['caption'] ?? ''];
        }
    } else {
        $media = ['kind'=>'comment','text'=>$post['caption'] ?? ''];
    }
}

// HTML output
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Embed post <?php echo esc($postid); ?></title>
<style>
  html,body{height:100%;margin:0;font-family:Arial,Helvetica,sans-serif;background:#111;color:#fff}
  .frame{position:relative;width:100%;max-width:1280px;margin:0 auto;background:#000;overflow:hidden}
  .aspect{position:relative;padding-top:56.25% /*16:9*/;}
  .content{position:absolute;top:0;left:0;right:0;bottom:0;display:flex;align-items:center;justify-content:center}
  .video, iframe, video{width:100%;height:100%;background:#000;display:block}
  .audio-card{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:1rem;color:#fff}
  .audio-art{width:60%;max-width:420px;height:auto;border-radius:6px;box-shadow:0 4px 14px rgba(0,0,0,.6);margin-bottom:12px}
  .logo{font-weight:700;font-size:28px;letter-spacing:1px}
  .caption{padding:1rem;font-size:1.05rem;line-height:1.4;color:#fff;text-align:left;max-height:100%;overflow:auto}
  audio{width:90%;max-width:900px}
</style>
</head>
<body>
<div class="frame">
  <div class="aspect">
    <div class="content">
<?php
switch ($media['kind']) {
    case 'youtube':
        $id = esc($media['id']);
        echo "<iframe class=\"video\" src=\"https://www.youtube.com/embed/{$id}?rel=0&autoplay=0\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture\" allowfullscreen></iframe>";
        break;
    case 'video':
        $src = esc($media['src']);
        echo "<video class=\"video\" controls playsinline controlsList=\"nodownload\"><source src=\"{$src}\"></video>";
        break;
    case 'audio':
        $src = esc($media['src'] ?? '');
        $art = esc($media['art'] ?? '');
        // show art if present, otherwise logo
        echo "<div class=\"audio-card\">";
        if ($art) {
            echo "<img class=\"audio-art\" src=\"" . $art . "\" alt=\"art\">";
        } else {
            echo "<div class=\"logo\">Street A&amp;R Mixshow</div>";
        }
        echo "<audio controls preload=\"none\"><source src=\"{$src}\"></audio>";
        echo "</div>";
        break;
    case 'comment':
    default:
        $text = nl2br(esc($media['text'] ?? ($post['caption'] ?? '')));
        echo "<div class=\"caption\">{$text}</div>";
        break;
}
?>
    </div>
  </div>
</div>
</body>
</html>