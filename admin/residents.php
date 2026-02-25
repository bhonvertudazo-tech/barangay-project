<?php
$title = 'Residents';
require_once __DIR__ . '/../includes/header.php';

require_role(['admin', 'staff']);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$action = (string)($_GET['action'] ?? '');
$id = (int)($_GET['id'] ?? 0);
$q = trim((string)($_GET['q'] ?? ''));

if ($action === 'view') {
    $action = '';
    $id = 0;
}

function redirect_self(string $query = ''): void
{
    $base = '/BMIS/barangay-system/admin/residents.php';
    if ($query !== '') {
        $base .= '?' . $query;
    }
    redirect($base);
}

function slug_username(string $value): string
{
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
    return $value;
}

function generate_password(int $length = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

function resident_age(?string $birthDate): string
{
    if (!$birthDate) {
        return '';
    }
    try {
        $d = new DateTime($birthDate);
        $now = new DateTime('today');
        return (string)$d->diff($now)->y;
    } catch (Throwable $e) {
        return '';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate($_POST['csrf_token'] ?? null);

    $postAction = (string)($_POST['action'] ?? '');

    if ($postAction === 'generate_login') {
        $rid = (int)($_POST['id'] ?? 0);
        if ($rid <= 0) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid resident.'];
            redirect_self();
        }

        $stmt = $pdo->prepare('SELECT id, first_name, last_name FROM residents WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $rid]);
        $res = $stmt->fetch();
        if (!$res) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Resident not found.'];
            redirect_self();
        }

        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE role='resident' AND resident_id = :rid LIMIT 1");
        $stmt->execute([':rid' => $rid]);
        $existing = $stmt->fetch();

        $newPasswordPlain = generate_password(10);
        $newPasswordHash = password_hash($newPasswordPlain, PASSWORD_DEFAULT);

        if ($existing) {
            $stmt = $pdo->prepare('UPDATE users SET password = :p, is_active = 1 WHERE id = :id');
            $stmt->execute([':p' => $newPasswordHash, ':id' => (int)$existing['id']]);

            $_SESSION['flash'] = [
                'type' => 'success',
                'text' => 'Mobile login reset. Username: ' . (string)$existing['username'] . ' Password: ' . $newPasswordPlain,
            ];
            redirect_self();
        }

        $base = slug_username((string)$res['first_name']) . slug_username((string)$res['last_name']);
        if ($base === '') {
            $base = 'resident';
        }

        $candidate = $base . $rid;
        for ($i = 0; $i < 20; $i++) {
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = :u LIMIT 1');
            $stmt->execute([':u' => $candidate]);
            if (!$stmt->fetchColumn()) {
                break;
            }
            $candidate = $base . $rid . random_int(10, 99);
        }

        $fullName = trim((string)$res['first_name'] . ' ' . (string)$res['last_name']);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, resident_id, is_active)
            VALUES (:u, :p, :n, 'resident', :rid, 1)");
        $stmt->execute([
            ':u' => $candidate,
            ':p' => $newPasswordHash,
            ':n' => $fullName,
            ':rid' => $rid,
        ]);

        $_SESSION['flash'] = [
            'type' => 'success',
            'text' => 'Mobile login created. Username: ' . $candidate . ' Password: ' . $newPasswordPlain,
        ];
        redirect_self();
    }

    if ($postAction === 'delete') {
        $deleteId = (int)($_POST['id'] ?? 0);
        if ($deleteId <= 0) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid resident.'];
            redirect_self();
        }

        $stmt = $pdo->prepare('DELETE FROM residents WHERE id = :id');
        $stmt->execute([':id' => $deleteId]);

        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Resident deleted.'];
        redirect_self();
    }

    if ($postAction === 'save') {
        $saveId = (int)($_POST['id'] ?? 0);

        $firstName = trim((string)($_POST['first_name'] ?? ''));
        $middleName = trim((string)($_POST['middle_name'] ?? ''));
        $lastName = trim((string)($_POST['last_name'] ?? ''));
        $birthDate = trim((string)($_POST['birth_date'] ?? ''));
        $gender = (string)($_POST['gender'] ?? '');
        $civilStatus = (string)($_POST['civil_status'] ?? '');
        $address = trim((string)($_POST['address'] ?? ''));
        $contact = trim((string)($_POST['contact_number'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $occupation = trim((string)($_POST['occupation'] ?? ''));
        $isActive = (int)($_POST['is_active'] ?? 1) === 1 ? 1 : 0;

        if ($firstName === '' || $lastName === '' || $birthDate === '' || $address === '') {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Please fill in all required fields.'];
            if ($saveId > 0) {
                redirect_self('action=edit&id=' . rawurlencode((string)$saveId));
            }
            redirect_self('action=add');
        }

        if (!in_array($gender, ['Male', 'Female'], true)) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid gender.'];
            if ($saveId > 0) {
                redirect_self('action=edit&id=' . rawurlencode((string)$saveId));
            }
            redirect_self('action=add');
        }

        if (!in_array($civilStatus, ['Single', 'Married', 'Widowed', 'Separated'], true)) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid civil status.'];
            if ($saveId > 0) {
                redirect_self('action=edit&id=' . rawurlencode((string)$saveId));
            }
            redirect_self('action=add');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid email.'];
            if ($saveId > 0) {
                redirect_self('action=edit&id=' . rawurlencode((string)$saveId));
            }
            redirect_self('action=add');
        }

        if ($saveId > 0) {
            $stmt = $pdo->prepare('UPDATE residents SET
                first_name=:fn,
                middle_name=:mn,
                last_name=:ln,
                birth_date=:bd,
                gender=:g,
                civil_status=:cs,
                address=:addr,
                contact_number=:cn,
                email=:em,
                occupation=:occ,
                is_active=:ia
                WHERE id=:id');
            $stmt->execute([
                ':fn' => $firstName,
                ':mn' => ($middleName !== '' ? $middleName : null),
                ':ln' => $lastName,
                ':bd' => $birthDate,
                ':g' => $gender,
                ':cs' => $civilStatus,
                ':addr' => $address,
                ':cn' => ($contact !== '' ? $contact : null),
                ':em' => ($email !== '' ? $email : null),
                ':occ' => ($occupation !== '' ? $occupation : null),
                ':ia' => $isActive,
                ':id' => $saveId,
            ]);

            $_SESSION['flash'] = ['type' => 'success', 'text' => 'Resident updated.'];
            redirect_self();
        }

        $stmt = $pdo->prepare('INSERT INTO residents (first_name, middle_name, last_name, birth_date, gender, civil_status, address, contact_number, email, occupation, is_active)
            VALUES (:fn,:mn,:ln,:bd,:g,:cs,:addr,:cn,:em,:occ,:ia)');
        $stmt->execute([
            ':fn' => $firstName,
            ':mn' => ($middleName !== '' ? $middleName : null),
            ':ln' => $lastName,
            ':bd' => $birthDate,
            ':g' => $gender,
            ':cs' => $civilStatus,
            ':addr' => $address,
            ':cn' => ($contact !== '' ? $contact : null),
            ':em' => ($email !== '' ? $email : null),
            ':occ' => ($occupation !== '' ? $occupation : null),
            ':ia' => $isActive,
        ]);

        $newId = (int)$pdo->lastInsertId();
        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Resident created.'];
        redirect_self();
    }
}

$resident = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM residents WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $resident = $stmt->fetch();
    if (!$resident) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Resident not found.'];
        redirect_self();
    }
}

$rows = [];
if ($action === '' || $action === 'list') {
    if ($q !== '') {
        $stmt = $pdo->prepare("SELECT r.*, rl.id AS user_id, rl.username AS login_username
            FROM residents r
            LEFT JOIN resident_logins rl ON rl.resident_id = r.id
            WHERE r.first_name LIKE :q OR r.last_name LIKE :q OR r.email LIKE :q
            ORDER BY r.created_at DESC
            LIMIT 500");
        $stmt->execute([':q' => '%' . $q . '%']);
        $rows = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("SELECT r.*, rl.id AS user_id, rl.username AS login_username
            FROM residents r
            LEFT JOIN resident_logins rl ON rl.resident_id = r.id
            ORDER BY r.created_at DESC
            LIMIT 500");
        $rows = $stmt->fetchAll();
    }
}
?>

<?php if (is_array($flash) && !empty($flash['text'])): ?>
    <div class="alert alert-<?= h((string)($flash['type'] ?? 'info')) ?>" role="alert"><?= h((string)$flash['text']) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <?php
    $r = is_array($resident) ? $resident : [
        'id' => 0,
        'first_name' => '',
        'middle_name' => '',
        'last_name' => '',
        'birth_date' => '',
        'gender' => 'Male',
        'civil_status' => 'Single',
        'address' => '',
        'contact_number' => '',
        'email' => '',
        'occupation' => '',
        'is_active' => 1,
    ];
    ?>

    <div class="cardish p-3 p-md-4" style="max-width:980px">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <div>
                <div class="h5 mb-0"><?= $action === 'edit' ? 'Edit Resident' : 'Add Resident' ?></div>
                <div class="text-muted small">Resident profile information.</div>
            </div>
            <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/residents.php">Back</a>
        </div>

        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h((string)$r['id']) ?>">

            <div class="col-12 col-md-4">
                <label class="form-label">First Name *</label>
                <input class="form-control" name="first_name" value="<?= h((string)$r['first_name']) ?>" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Middle Name</label>
                <input class="form-control" name="middle_name" value="<?= h((string)$r['middle_name']) ?>">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Last Name *</label>
                <input class="form-control" name="last_name" value="<?= h((string)$r['last_name']) ?>" required>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Birth Date *</label>
                <input class="form-control" type="date" name="birth_date" value="<?= h((string)$r['birth_date']) ?>" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Gender *</label>
                <select class="form-select" name="gender" required>
                    <option value="Male" <?= ((string)$r['gender'] === 'Male') ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= ((string)$r['gender'] === 'Female') ? 'selected' : '' ?>>Female</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Civil Status *</label>
                <select class="form-select" name="civil_status" required>
                    <option value="Single" <?= ((string)$r['civil_status'] === 'Single') ? 'selected' : '' ?>>Single</option>
                    <option value="Married" <?= ((string)$r['civil_status'] === 'Married') ? 'selected' : '' ?>>Married</option>
                    <option value="Widowed" <?= ((string)$r['civil_status'] === 'Widowed') ? 'selected' : '' ?>>Widowed</option>
                    <option value="Separated" <?= ((string)$r['civil_status'] === 'Separated') ? 'selected' : '' ?>>Separated</option>
                </select>
            </div>

            <div class="col-12">
                <label class="form-label">Address *</label>
                <textarea class="form-control" name="address" rows="3" required><?= h((string)$r['address']) ?></textarea>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Contact Number</label>
                <input class="form-control" name="contact_number" value="<?= h((string)$r['contact_number']) ?>">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" name="email" value="<?= h((string)$r['email']) ?>">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Occupation</label>
                <input class="form-control" name="occupation" value="<?= h((string)$r['occupation']) ?>">
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Active</label>
                <select class="form-select" name="is_active">
                    <option value="1" <?= ((int)$r['is_active'] === 1) ? 'selected' : '' ?>>Yes</option>
                    <option value="0" <?= ((int)$r['is_active'] === 0) ? 'selected' : '' ?>>No</option>
                </select>
            </div>

            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary btn-touch" type="submit">Save</button>
                <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/residents.php">Cancel</a>
            </div>
        </form>
    </div>

<?php else: ?>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <form class="d-flex gap-2" method="get" action="/BMIS/barangay-system/admin/residents.php">
            <input type="hidden" name="action" value="list">
            <input class="form-control" style="min-width:260px" name="q" placeholder="Search name/email..." value="<?= h($q) ?>">
            <button class="btn btn-outline-secondary btn-touch" type="submit">Search</button>
            <?php if ($q !== ''): ?>
                <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/residents.php">Clear</a>
            <?php endif; ?>
        </form>
        <a class="btn btn-primary btn-touch" href="/BMIS/barangay-system/admin/residents.php?action=add">Add Resident</a>
    </div>

    <div class="cardish">
        <div class="table-responsive-sticky">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>Name</th>
                    <th class="d-none d-md-table-cell">Birth Date</th>
                    <th class="d-none d-lg-table-cell">Contact</th>
                    <th class="d-none d-lg-table-cell">Email</th>
                    <th>Status</th>
                    <th style="width:70px"></th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="6" class="text-muted p-4">No residents found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= h((string)$row['last_name']) ?>, <?= h((string)$row['first_name']) ?></div>
                                <div class="text-muted small d-md-none"><?= h((string)$row['birth_date']) ?></div>
                            </td>
                            <td class="d-none d-md-table-cell"><?= h((string)$row['birth_date']) ?></td>
                            <td class="d-none d-lg-table-cell"><?= h((string)$row['contact_number']) ?></td>
                            <td class="d-none d-lg-table-cell"><?= h((string)$row['email']) ?></td>
                            <td>
                                <?php if ((int)$row['is_active'] === 1): ?>
                                    <span class="badge text-bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="/BMIS/barangay-system/admin/residents.php?action=edit&id=<?= h((string)$row['id']) ?>">Edit</a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <button class="dropdown-item js-mobile-login" type="button"
                                                data-resident-id="<?= h((string)$row['id']) ?>"
                                                data-resident-name="<?= h((string)$row['last_name']) ?>, <?= h((string)$row['first_name']) ?>"
                                                data-has-login="<?= !empty($row['user_id']) ? '1' : '0' ?>">
                                                <?= !empty($row['user_id']) ? 'Reset Mobile Login' : 'Generate Mobile Login' ?>
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="mobileLoginModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mobile Login</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-muted small mb-2" id="mlResident"></div>

                    <div class="alert alert-danger d-none" id="mlError"></div>
                    <div class="alert alert-info" id="mlLoading">Generating credentials...</div>

                    <div id="mlResult" class="d-none">
                        <div class="mb-2">
                            <div class="text-muted small">Username</div>
                            <div class="fw-semibold" id="mlUsername"></div>
                        </div>
                        <div class="mb-3">
                            <div class="text-muted small">Password</div>
                            <div class="fw-semibold" id="mlPassword"></div>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="mlCopy">Copy</button>
                        <div class="form-text">Copy these and give to the resident. Password is shown only once.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function(){
      function init(){
        if(!window.bootstrap || !window.bootstrap.Modal){
          return false;
        }
        var modalEl = document.getElementById('mobileLoginModal');
        if(!modalEl) return true;
        var modal = new bootstrap.Modal(modalEl);

      var mlResident = document.getElementById('mlResident');
      var mlError = document.getElementById('mlError');
      var mlLoading = document.getElementById('mlLoading');
      var mlResult = document.getElementById('mlResult');
      var mlUsername = document.getElementById('mlUsername');
      var mlPassword = document.getElementById('mlPassword');
      var mlCopy = document.getElementById('mlCopy');

      function setState(state){
        mlError.classList.add('d-none');
        mlResult.classList.add('d-none');
        mlLoading.classList.add('d-none');
        if(state === 'loading') mlLoading.classList.remove('d-none');
        if(state === 'result') mlResult.classList.remove('d-none');
        if(state === 'error') mlError.classList.remove('d-none');
      }

      async function generate(residentId, residentName){
        mlResident.textContent = residentName;
        mlError.textContent = '';
        mlUsername.textContent = '';
        mlPassword.textContent = '';
        setState('loading');
        modal.show();

        try{
          var form = new FormData();
          form.append('csrf_token', <?= json_encode(csrf_token()) ?>);
          form.append('resident_id', residentId);

          var resp = await fetch('/BMIS/barangay-system/admin/resident_mobile_login.php', {
            method: 'POST',
            body: form,
            credentials: 'same-origin'
          });

          var data = null;
          try {
            data = await resp.json();
          } catch (_e) {
            var txt = await resp.text();
            throw new Error('Unexpected response. ' + (txt ? txt.slice(0, 120) : ''));
          }

          if(!resp.ok || !data || !data.ok){
            throw new Error((data && data.error) ? data.error : 'Request failed');
          }

          mlUsername.textContent = data.username;
          mlPassword.textContent = data.password;
          setState('result');
        }catch(e){
          mlError.textContent = e && e.message ? e.message : 'Failed';
          setState('error');
        }
      }

      document.addEventListener('click', function(e){
        var btn = e.target.closest('.js-mobile-login');
        if(!btn) return;
        var rid = btn.getAttribute('data-resident-id');
        var name = btn.getAttribute('data-resident-name') || '';
        generate(rid, name);
      });

      if(mlCopy){
        mlCopy.addEventListener('click', async function(){
          var text = 'Username: ' + (mlUsername.textContent || '') + '\nPassword: ' + (mlPassword.textContent || '');
          try{
            await navigator.clipboard.writeText(text);
            mlCopy.textContent = 'Copied';
            setTimeout(function(){ mlCopy.textContent = 'Copy'; }, 1200);
          }catch(_){
            // ignore
          }
        });
      }
        return true;
      }

      document.addEventListener('DOMContentLoaded', function(){
        if(init()) return;
        var tries = 0;
        var t = setInterval(function(){
          tries++;
          if(init() || tries > 40){
            clearInterval(t);
          }
        }, 50);
      });
    })();
    </script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
