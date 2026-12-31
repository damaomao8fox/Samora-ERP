<?php
declare(strict_types=1);
// Local operator only: not served by Apache. Never accept a password on argv.
if (PHP_SAPI !== 'cli') { exit(2); }
use App\Models\User\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
require dirname(__DIR__).'/vendor/autoload.php';
$options = getopt('', ['name:', 'email:', 'password-stdin']);
$_SERVER['argv'][1] = 'db:seed';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function promptLine(string $label, bool $secret = false): string {
    fwrite(STDERR, $label);
    if ($secret && !stream_isatty(STDIN)) {
        throw new RuntimeException('Use a terminal, or pass --name, --email and --password-stdin.');
    }
    if ($secret) {
        exec('stty -echo', $ignored, $status);
        if ($status !== 0) { throw new RuntimeException('Cannot disable terminal echo.'); }
    }
    try {
        $s = fgets(STDIN);
        if ($s === false) { throw new RuntimeException('Missing input.'); }
        return rtrim($s, "\r\n");
    } finally {
        if ($secret) { exec('stty echo'); fwrite(STDERR, "\n"); }
    }
}
try {
    if (DB::getDriverName() !== 'mysql' || !DB::table('company')->exists()) {
        throw new RuntimeException('Start the MySQL deployment and wait for the application to become healthy first.');
    }
    if (User::where('role', 'admin')->exists()) { throw new RuntimeException('An administrator already exists; no changes made.'); }
    $stdin = array_key_exists('password-stdin', $options);
    if ($stdin && (!isset($options['name'], $options['email']) || stream_isatty(STDIN))) {
        throw new RuntimeException('--password-stdin requires piped input and both --name and --email.');
    }
    $name = trim($options['name'] ?? promptLine('Administrator name: '));
    $email = trim($options['email'] ?? promptLine('Administrator email: '));
    $pass = $stdin ? rtrim((string) fgets(STDIN), "\r\n") : promptLine('Administrator password (12-72 bytes): ', true);
    if (!$stdin && !hash_equals($pass, promptLine('Repeat password: ', true))) { throw new RuntimeException('Passwords do not match.'); }
    if ($name === '' || mb_strlen($name) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
        || strlen($pass) < 12 || strlen($pass) > 72 || str_contains($pass, "\0")) {
        throw new RuntimeException('Check the name, email, and 12-72 byte password.');
    }
    if ((int) DB::selectOne("SELECT GET_LOCK('samora_create_first_admin', 30) AS acquired")->acquired !== 1) {
        throw new RuntimeException('Administrator setup lock timed out.');
    }
    try {
        DB::transaction(static function () use ($name, $email, $pass): void {
            if (User::where('role', 'admin')->exists()) { throw new RuntimeException('An administrator already exists; no changes made.'); }
            if (User::where('email', $email)->exists()) { throw new RuntimeException('That email already has an account; no changes made.'); }
            $user = new User();
            $user->name = $name; $user->email = $email; $user->role = 'admin';
            $user->password = Hash::make($pass); $user->email_verified_at = now();
            $user->save();
        });
    } finally {
        DB::selectOne("SELECT RELEASE_LOCK('samora_create_first_admin')");
    }
    echo "First administrator created. Sign in at /login.\n";
} catch (RuntimeException $e) {
    // Database exceptions may include SQL/bindings; never print them here.
    if ($e instanceof Illuminate\Database\QueryException || $e instanceof PDOException) {
        fwrite(STDERR, "Database operation failed; check that the app is healthy.\n");
    } else { fwrite(STDERR, $e->getMessage()."\n"); }
    exit(1);
}
