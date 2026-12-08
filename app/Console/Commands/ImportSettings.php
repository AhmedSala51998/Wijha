<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

final class ImportSettings extends Command
{
    protected $signature = 'wijha:import-settings {source : Path to the existing native PHP .env file}';

    protected $description =
        'Create the Laravel environment using the existing database, passport and mail settings';

    public function handle(): int
    {
        $source = (string) $this->argument('source');
        if (! is_file($source) || ! is_readable($source)) {
            $this->error('The source settings file could not be read.');

            return self::FAILURE;
        }
        $values = [];
        foreach (file($source, FILE_IGNORE_NEW_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || ! str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $value = trim($value);
            if (strlen($value) >= 2 && in_array($value[0], ['"', "'"], true)
                && $value[0] === substr($value, -1)) {
                $value = substr($value, 1, -1);
            }
            $values[trim($key)] = $value;
        }
        if (! preg_match('/^[0-9a-f]{64}$/i', $values['APP_KEY'] ?? '')) {
            $this->error('The original 64-character passport encryption key is required.');

            return self::FAILURE;
        }
        $values['WIJHA_PASSPORT_KEY'] = $values['APP_KEY'];
        $values['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
        $values['DB_DATABASE'] = $values['DB_NAME'] ?? 'wijha';
        $values['DB_USERNAME'] = $values['DB_USER'] ?? 'root';
        $contents = preg_replace_callback(
            '/^([A-Z_]+)=.*$/m',
            static function (array $match) use ($values) {
                $key = $match[1];
                if (! array_key_exists($key, $values)) {
                    return $match[0];
                }

                return $key.'="'.addcslashes($values[$key], '\"$').'"';
            },
            file_get_contents(base_path('.env.example'))
        );
        $path = base_path('.env');
        $previousMask = umask(077);
        try {
            $file = @fopen($path, 'xb');
        } finally {
            umask($previousMask);
        }
        if (! $file) {
            $this->error('Could not create .env. An existing file is preserved.');

            return self::FAILURE;
        }
        $written = fwrite($file, $contents);
        $closed = fclose($file);
        if ($written !== strlen($contents) || ! $closed) {
            unlink($path);
            $this->error('Could not finish writing .env.');

            return self::FAILURE;
        }
        $this->info(
            'Settings imported. The existing passport encryption key was preserved.'
        );

        return self::SUCCESS;
    }
}
