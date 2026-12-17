<?php

declare(strict_types=1);

// Creates an admin account, or gives admin access to an existing one.
// Usage: php bin/create-admin.php

use App\Config;
use App\Data\Database;
use App\Data\Users;
use App\Service\Validator;

require dirname(__DIR__) . '/src/bootstrap.php';

$ask = static function (string $question, bool $hidden = false): string {
    $hide = $hidden && stream_isatty(STDIN);
    echo $question;
    if ($hide) {
        shell_exec('stty -echo');
    }
    $answer = rtrim((string) fgets(STDIN), "\r\n");
    if ($hide) {
        shell_exec('stty echo');
        echo "\n";
    }

    return $answer;
};

$users = new Users(Database::connect(Config::fromEnvironment(dirname(__DIR__))));
$input = ['email' => $ask('Email: ')];

$existing = $users->findByEmail(trim($input['email']));
if ($existing !== null) {
    $users->setAdmin((int) $existing['id'], true);
    echo "{$existing['email']} is now an admin.\n";
    exit(0);
}

$input['first_name'] = $ask('First name: ');
$input['last_name'] = $ask('Last name: ');
$input['password'] = $ask('Password (at least 10 characters): ', true);
$input['password_again'] = $ask('Password again: ', true);

$check = (new Validator($input))
    ->email('email')
    ->text('first_name', 'a first name', 100)
    ->text('last_name', 'a last name', 100)
    ->newPassword('password', 'password_again');
if (!$check->passes()) {
    fwrite(STDERR, implode("\n", $check->errors) . "\n");
    exit(1);
}

$values = $check->values;
$users->add($values['first_name'], $values['last_name'], $values['email'], $input['password'], true);
echo "Admin account created for {$values['email']}.\n";
