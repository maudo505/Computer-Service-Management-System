<?php
require_once __DIR__ . '/../../includes/auth.php';
require_admin();


$id = get_id();
$account = find_record('users', $id);


if (!$account) {
    flash('error', 'User not found.');
    redirect('pages/users/index.php');
}


$isSelf = $id === current_user()['id'];


$errors = [];


$data = [
    'full_name' => $account['full_name'],
    'email'     => $account['email'],
    'role'      => $account['role']
];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();


    $data = clean_input($_POST, ['full_name', 'email', 'role']);


    if ($isSelf) {
        $data['role'] = $account['role'];
    }


    // Basic validation
    $errors = validate($data, [
        'full_name' => ['required', 'max:100', 'person_name'],
        'email'     => ['required', 'email', 'max:120'],
        'role'      => ['required', 'in:' . implode(',', array_keys(ROLES))],
    ]);


    // Update user if there are no validation errors
    if (!$errors) {
        try {
            db()->prepare(
                'UPDATE users
                 SET full_name = ?, email = ?, role = ?
                 WHERE id = ?'
            )->execute([
                $data['full_name'],
                $data['email'],
                $data['role'],
                $id
            ]);


            log_activity(
                "Updated user {$account['user_code']} ({$account['username']}) role={$data['role']}"
            );


            // Update session if editing own account
            if ($isSelf) {
                $_SESSION['user']['full_name'] = $data['full_name'];
            }


            flash('success', 'User updated.');
            redirect('pages/users/index.php');


        } catch (PDOException $e) {


            if (is_duplicate($e)) {
                $errors['email'] =
                    'This email is already used by another account.';
            } else {
                log_error('Updating user failed', $e);


                $errors['form'] =
                    'Could not update the user. Please try again.';
            }
        }
    }
}


$pageTitle = 'Edit user';
$activeNav = 'users';


require __DIR__ . '/../../includes/header.php';
?>


<div class="page-head">
    <div>
        <p class="eyebrow">
            <a href="index.php">Users</a>
            <?= icon('chevron-right') ?>
            <span class="mono"><?= e($account['user_code'] . ' · ' . $account['username']) ?></span>
        </p>


        <h1>Edit user</h1>
    </div>
</div>


<form method="post" class="card form-card" novalidate data-validate>


    <?= csrf_field() ?>


    <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error">
            <?= e($errors['form']) ?>
        </div>
    <?php endif; ?>


    <div class="form-grid">


        <?= form_input(
            'full_name',
            'Full name',
            $data,
            $errors,
            'text',
            'maxlength="100" required ' . rules_attr('person_name')
        ) ?>


        <?= form_input(
            'email',
            'Email',
            $data,
            $errors,
            'email',
            'maxlength="120" required ' . rules_attr('email')
        ) ?>


        <?php if ($isSelf): ?>


            <p class="muted small field-wide">
                You cannot change your own role.
            </p>


        <?php else: ?>


            <?= form_select(
                'role',
                'Role',
                ROLES,
                $data,
                $errors
            ) ?>


        <?php endif; ?>


    </div>


    <div class="form-actions">


        <a class="btn btn-ghost" href="index.php">
            Cancel
        </a>


        <button type="submit" class="btn btn-primary">
            Save changes
        </button>


    </div>


</form>


<?php require __DIR__ . '/../../includes/footer.php'; ?>