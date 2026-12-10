<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/** Web installer for cPanel hosting without Terminal access: /install */
class InstallController extends Controller
{
    public function requirements(): array
    {
        $paths = ['storage', 'storage/framework', 'storage/logs', 'bootstrap/cache', 'public/uploads'];
        $checks = [
            'PHP >= 8.2' => version_compare(PHP_VERSION, '8.2.0', '>='),
        ];
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'zip', 'curl'] as $ext) {
            $checks['PHP extension: '.$ext] = extension_loaded($ext);
        }
        foreach ($paths as $p) {
            $checks['Writable: '.$p] = is_writable(base_path($p));
        }
        $checks['Writable: .env'] = is_writable(base_path('.env')) || (! file_exists(base_path('.env')) && is_writable(base_path()));
        return $checks;
    }

    public function index(Request $request)
    {
        return view('install.index', ['checks' => $this->requirements(), 'url' => $request->getSchemeAndHttpHost().rtrim(str_replace('/index.php', '', $request->getBaseUrl()), '/')]);
    }

    public function install(Request $request)
    {
        $data = $request->validate([
            'app_url' => 'required|url',
            'db_host' => 'required|string',
            'db_port' => 'required|integer',
            'db_database' => 'required|string',
            'db_username' => 'required|string',
            'db_password' => 'nullable|string',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email',
            'admin_phone' => 'nullable|string|max:20',
            'admin_password' => 'required|string|min:6|confirmed',
            'demo' => 'nullable|boolean',
        ]);
        if (in_array(false, $this->requirements(), true)) {
            return back()->withInput()->with('error', __('Please fix the server requirements first.'));
        }
        try {
            $pdo = new \PDO("mysql:host={$data['db_host']};port={$data['db_port']};dbname={$data['db_database']};charset=utf8mb4", $data['db_username'], $data['db_password'] ?? '');
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', __('Database connection failed').': '.$e->getMessage());
        }

        $this->writeEnv([
            'APP_URL' => $data['app_url'], 'APP_ENV' => 'production', 'APP_DEBUG' => 'false',
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => $data['db_host'], 'DB_PORT' => $data['db_port'],
            'DB_DATABASE' => $data['db_database'], 'DB_USERNAME' => $data['db_username'], 'DB_PASSWORD' => $data['db_password'] ?? '',
            'SESSION_DRIVER' => 'file', 'QUEUE_CONNECTION' => 'database', 'CACHE_STORE' => 'file',
        ]);

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $data['db_host'], 'database.connections.mysql.port' => $data['db_port'],
            'database.connections.mysql.database' => $data['db_database'], 'database.connections.mysql.username' => $data['db_username'],
            'database.connections.mysql.password' => $data['db_password'] ?? '',
        ]);
        DB::purge('mysql');

        @set_time_limit(600);
        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--class' => \Database\Seeders\PlatformSeeder::class, '--force' => true]);
            User::updateOrCreate(['institute_id' => null, 'role' => 'superadmin', 'login_id' => $data['admin_email']], [
                'name' => $data['admin_name'], 'email' => $data['admin_email'], 'phone' => $data['admin_phone'] ?? null,
                'password' => $data['admin_password'], 'is_active' => true,
            ]);
            if ($request->boolean('demo')) {
                Artisan::call('db:seed', ['--class' => \Database\Seeders\DemoSchoolSeeder::class, '--force' => true]);
            }
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', __('Installation failed').': '.$e->getMessage());
        }
        file_put_contents(storage_path('installed'), now()->toDateTimeString());
        try {
            Artisan::call('config:clear');
            Artisan::call('view:clear');
        } catch (\Throwable $e) {
        }
        return view('install.done', ['demo' => $request->boolean('demo'), 'url' => rtrim($data['app_url'], '/')]);
    }

    protected function writeEnv(array $values): void
    {
        $path = base_path('.env');
        if (! file_exists($path)) {
            copy(base_path('.env.example'), $path);
        }
        $env = file_get_contents($path);
        if (! preg_match('/^APP_KEY=base64:.+$/m', $env)) {
            $values['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
        }
        foreach ($values as $k => $v) {
            $v = (string) $v;
            $quoted = preg_match('/[\s#"\'$\\\\]/', $v) ? '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $v).'"' : $v;
            if (preg_match("/^{$k}=.*$/m", $env)) {
                $env = preg_replace("/^{$k}=.*$/m", $k.'='.str_replace(['\\', '$'], ['\\\\', '\$'], $quoted), $env);
            } else {
                $env .= "\n{$k}={$quoted}";
            }
        }
        file_put_contents($path, $env);
    }
}
