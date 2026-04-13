<?php
require_once 'config.php';
requireLogin();

$settingsFile = DATA_DIR . 'settings.json';
$galleryFile = DATA_DIR . 'gallery.json';

// Default settings
$defaultSettings = [
    'firma_name' => 'Baggerungen Mitterlehner',
    'inhaber' => 'Franz Mitterlehner',
    'telefon' => '',
    'email' => 'office@baggerungen-mitterlehner.at',
    'adresse' => 'Mayrhofen 22',
    'ort' => 'Strengberg',
    'plz' => '3314',
    'bundesland' => 'Niederösterreich',
    'webseite' => 'baggerungen-mitterlehner.at',
    'beschreibung' => ''
];

$settings = loadJSON($settingsFile) ?? $defaultSettings;
$gallery = loadJSON($galleryFile) ?? [];

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = 'Sicherheitstoken ungültig.';
        $messageType = 'error';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'save_settings') {
        // Save personal data
        $settings['firma_name'] = trim($_POST['firma_name'] ?? '');
        $settings['inhaber'] = trim($_POST['inhaber'] ?? '');
        $settings['telefon'] = trim($_POST['telefon'] ?? '');
        $settings['email'] = trim($_POST['email'] ?? '');
        $settings['adresse'] = trim($_POST['adresse'] ?? '');
        $settings['ort'] = trim($_POST['ort'] ?? '');
        $settings['plz'] = trim($_POST['plz'] ?? '');
        $settings['bundesland'] = trim($_POST['bundesland'] ?? '');
        $settings['webseite'] = trim($_POST['webseite'] ?? '');
        $settings['beschreibung'] = trim($_POST['beschreibung'] ?? '');

        if (saveJSON($settingsFile, $settings)) {
            $message = 'Deine Daten wurden gespeichert.';
            $messageType = 'success';
        } else {
            $message = 'Fehler beim Speichern deiner Daten.';
            $messageType = 'error';
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_photo') {
        // Delete photo
        $photoId = $_POST['photo_id'] ?? '';
        $photoKey = null;

        // Find photo in gallery
        foreach ($gallery as $key => $photo) {
            if ($photo['id'] === $photoId) {
                $photoKey = $key;
                break;
            }
        }

        if ($photoKey !== null) {
            $photo = $gallery[$photoKey];
            $filePath = UPLOADS_DIR . $photo['filename'];

            // Delete file
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            // Remove from gallery
            unset($gallery[$photoKey]);
            $gallery = array_values($gallery); // Re-index array

            if (saveJSON($galleryFile, $gallery)) {
                $message = 'Dein Foto wurde gelöscht.';
                $messageType = 'success';
            } else {
                $message = 'Fehler beim Löschen deines Fotos.';
                $messageType = 'error';
            }
        }
    }
}

// Handle file uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photos'])) {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = 'Sicherheitstoken ungültig.';
        $messageType = 'error';
    } else {
        $files = $_FILES['photos'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 10 * 1024 * 1024; // 10MB
        $uploadCount = 0;

        // Handle single or multiple files
        $filenames = is_array($files['name']) ? $files['name'] : [$files['name']];
        $filetypes = is_array($files['type']) ? $files['type'] : [$files['type']];
        $filesizes = is_array($files['size']) ? $files['size'] : [$files['size']];
        $tmpnames = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];

        for ($i = 0; $i < count($filenames); $i++) {
            $filename = $filenames[$i];
            $filetype = $filetypes[$i];
            $filesize = $filesizes[$i];
            $tmpname = $tmpnames[$i];

            // Validate file
            if ($filesize > $maxSize) {
                continue;
            }

            if (!in_array($filetype, $allowedMimes)) {
                continue;
            }

            if (!is_uploaded_file($tmpname)) {
                continue;
            }

            // Generate unique filename
            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            $newFilename = time() . '_' . uniqid() . '.' . $ext;
            $newFilePath = UPLOADS_DIR . $newFilename;

            // Move uploaded file
            if (move_uploaded_file($tmpname, $newFilePath)) {
                // Add to gallery
                $gallery[] = [
                    'id' => uniqid(),
                    'filename' => $newFilename,
                    'original_name' => $filename,
                    'uploaded_at' => date('Y-m-d H:i:s')
                ];
                $uploadCount++;
            }
        }

        if ($uploadCount > 0) {
            if (saveJSON($galleryFile, $gallery)) {
                $message = $uploadCount . ' Foto(s) wurde(n) hochgeladen.';
                $messageType = 'success';
            } else {
                $message = 'Fehler beim Speichern deiner Fotos.';
                $messageType = 'error';
            }
        } else {
            $message = 'Keine gültigen Fotos zum Hochladen gefunden.';
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Baggerungen Mitterlehner</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
        }

        body {
            background: #1A1F16;
            font-family: 'DM Sans', sans-serif;
            color: #F5F0E8;
        }

        .topbar {
            background: #232B1F;
            border-bottom: 1px solid rgba(122, 140, 68, 0.10);
            padding: 1.25rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topbar-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #F5F0E8;
        }

        .topbar-logout {
            padding: 0.75rem 1.5rem;
            background: rgba(192, 57, 43, 0.15);
            color: #E74C3C;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s ease;
        }

        .topbar-logout:hover {
            background: rgba(192, 57, 43, 0.25);
        }

        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .message {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .message.success {
            background: rgba(74, 124, 89, 0.15);
            color: #4A7C59;
            border-left: 3px solid #4A7C59;
        }

        .message.error {
            background: rgba(192, 57, 43, 0.15);
            color: #E74C3C;
            border-left: 3px solid #E74C3C;
        }

        .section {
            margin-bottom: 3rem;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #F5F0E8;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid rgba(122, 140, 68, 0.4);
        }

        .card {
            background: #232B1F;
            border: 1px solid rgba(122, 140, 68, 0.10);
            border-radius: 16px;
            padding: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-row.full {
            grid-template-columns: 1fr;
        }

        label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: rgba(242, 237, 227, 0.65);
            margin-bottom: 0.5rem;
        }

        input[type="text"],
        input[type="email"],
        input[type="tel"],
        textarea {
            width: 100%;
            padding: 12px 16px;
            background: #2A3224;
            border: 1px solid rgba(122, 140, 68, 0.12);
            border-radius: 10px;
            color: #F5F0E8;
            font-family: 'DM Sans', sans-serif;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        input[type="text"]::placeholder,
        input[type="email"]::placeholder,
        input[type="tel"]::placeholder,
        textarea::placeholder {
            color: rgba(242, 237, 227, 0.4);
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus,
        textarea:focus {
            outline: none;
            border-color: #D4812A;
            box-shadow: 0 0 0 3px rgba(212, 129, 42, 0.15);
            background: #303A2A;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        .submit-btn {
            padding: 12px 32px;
            background: linear-gradient(135deg, #D4812A, #BE7224);
            color: #0D0D0F;
            border: none;
            border-radius: 50px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(212, 129, 42, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .upload-zone {
            border: 2px dashed rgba(122, 140, 68, 0.12);
            border-radius: 16px;
            padding: 2.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: 1.5rem;
        }

        .upload-zone:hover {
            border-color: #D4812A;
            background: rgba(212, 129, 42, 0.05);
        }

        .upload-zone.dragover {
            border-color: #D4812A;
            background: rgba(212, 129, 42, 0.1);
        }

        .upload-zone-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .upload-zone-text {
            font-size: 0.95rem;
            color: #F5F0E8;
            margin-bottom: 0.25rem;
        }

        .upload-zone-subtext {
            font-size: 0.85rem;
            color: rgba(242, 237, 227, 0.6);
        }

        .file-input-hidden {
            display: none;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .photo-card {
            background: #2A3224;
            border: 1px solid rgba(122, 140, 68, 0.12);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.2s ease;
        }

        .photo-card:hover {
            border-color: rgba(212, 129, 42, 0.3);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
        }

        .photo-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            display: block;
        }

        .photo-info {
            padding: 1rem;
        }

        .photo-name {
            font-size: 0.85rem;
            color: #F5F0E8;
            font-weight: 500;
            margin-bottom: 0.25rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .photo-date {
            font-size: 0.75rem;
            color: rgba(242, 237, 227, 0.6);
            margin-bottom: 0.75rem;
        }

        .delete-btn {
            width: 100%;
            padding: 0.625rem 1rem;
            background: rgba(192, 57, 43, 0.15);
            color: #E74C3C;
            border: 1px solid rgba(192, 57, 43, 0.3);
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .delete-btn:hover {
            background: rgba(192, 57, 43, 0.25);
            border-color: #E74C3C;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            color: rgba(242, 237, 227, 0.6);
        }

        @media (max-width: 1024px) {
            .photo-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .topbar {
                padding: 1rem;
            }

            .topbar-title {
                font-size: 1rem;
            }

            .container {
                margin: 1rem auto;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .photo-grid {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 1.5rem;
            }

            .upload-zone {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="topbar-title">Baggerungen Mitterlehner — Admin</div>
        <a href="logout.php" class="topbar-logout">Abmelden</a>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($messageType); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Section 1: Deine persönlichen Daten -->
        <div class="section">
            <h2 class="section-title">Deine persönlichen Daten</h2>
            <div class="card">
                <form method="POST" action="">
                    <?php echo getCSRFTokenField(); ?>
                    <input type="hidden" name="action" value="save_settings">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="firma_name">Dein Firmenname</label>
                            <input type="text" id="firma_name" name="firma_name" value="<?php echo htmlspecialchars($settings['firma_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="inhaber">Dein Name</label>
                            <input type="text" id="inhaber" name="inhaber" value="<?php echo htmlspecialchars($settings['inhaber']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Deine E-Mail</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($settings['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="telefon">Deine Telefonnummer</label>
                            <input type="tel" id="telefon" name="telefon" value="<?php echo htmlspecialchars($settings['telefon']); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="adresse">Deine Adresse</label>
                            <input type="text" id="adresse" name="adresse" value="<?php echo htmlspecialchars($settings['adresse']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="ort">Dein Ort</label>
                            <input type="text" id="ort" name="ort" value="<?php echo htmlspecialchars($settings['ort']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="plz">Deine PLZ</label>
                            <input type="text" id="plz" name="plz" value="<?php echo htmlspecialchars($settings['plz']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="bundesland">Dein Bundesland</label>
                            <input type="text" id="bundesland" name="bundesland" value="<?php echo htmlspecialchars($settings['bundesland']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row full">
                        <div class="form-group">
                            <label for="webseite">Deine Webseite</label>
                            <input type="text" id="webseite" name="webseite" value="<?php echo htmlspecialchars($settings['webseite']); ?>">
                        </div>
                    </div>

                    <div class="form-row full">
                        <div class="form-group">
                            <label for="beschreibung">Deine Beschreibung</label>
                            <textarea id="beschreibung" name="beschreibung"><?php echo htmlspecialchars($settings['beschreibung']); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="submit-btn">Speichern</button>
                </form>
            </div>
        </div>

        <!-- Section 2: Deine Kundenfotos -->
        <div class="section">
            <h2 class="section-title">Deine Kundenfotos</h2>
            <div class="card">
                <!-- Upload Zone -->
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <?php echo getCSRFTokenField(); ?>
                    <div class="upload-zone" id="uploadZone">
                        <div class="upload-zone-icon">📷</div>
                        <div class="upload-zone-text">Deine Fotos hier ziehen oder klicken</div>
                        <div class="upload-zone-subtext">JPG, JPEG, PNG, WebP bis 10MB</div>
                        <input type="file" id="fileInput" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="file-input-hidden">
                    </div>
                </form>

                <!-- Photo Grid -->
                <?php if (count($gallery) > 0): ?>
                    <div class="photo-grid">
                        <?php foreach ($gallery as $photo): ?>
                            <div class="photo-card">
                                <img src="../assets/uploads/gallery/<?php echo htmlspecialchars($photo['filename']); ?>" alt="<?php echo htmlspecialchars($photo['original_name']); ?>" class="photo-image">
                                <div class="photo-info">
                                    <div class="photo-name" title="<?php echo htmlspecialchars($photo['original_name']); ?>"><?php echo htmlspecialchars($photo['original_name']); ?></div>
                                    <div class="photo-date"><?php echo htmlspecialchars($photo['uploaded_at']); ?></div>
                                    <form method="POST" action="" style="margin: 0;" onsubmit="return confirm('Möchtest du dieses Foto wirklich löschen?');">
                                        <?php echo getCSRFTokenField(); ?>
                                        <input type="hidden" name="action" value="delete_photo">
                                        <input type="hidden" name="photo_id" value="<?php echo htmlspecialchars($photo['id']); ?>">
                                        <button type="submit" class="delete-btn">Löschen</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Keine Fotos hochgeladen. Lade deine ersten Kundenfotos hoch!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        const uploadZone = document.getElementById('uploadZone');
        const fileInput = document.getElementById('fileInput');
        const uploadForm = document.getElementById('uploadForm');

        uploadZone.addEventListener('click', function(e) {
            if (e.target !== fileInput) fileInput.click();
        });

        fileInput.addEventListener('change', function() {
            if (fileInput.files.length > 0) uploadForm.submit();
        });

        uploadZone.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadZone.classList.add('dragover');
        });

        uploadZone.addEventListener('dragleave', function() {
            uploadZone.classList.remove('dragover');
        });

        uploadZone.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadZone.classList.remove('dragover');
            fileInput.files = e.dataTransfer.files;
            if (fileInput.files.length > 0) uploadForm.submit();
        });
    </script>
</body>
</html>
