<?php

namespace App\Console\Commands;

use App\Services\Payments\PaymentGatewayException;
use App\Services\Payments\SingaPayGateway;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('readora:singapay {--create= : Create an owned account with this name}')]
#[Description('Check the SingaPay credentials and list the account ids for SINGAPAY_ACCOUNT_ID')]
class SingaPayCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SingaPayGateway $gateway): int
    {
        $this->components->twoColumnDetail('Base URL', (string) config('services.singapay.base_url'));

        foreach (['partner_id' => 'SINGAPAY_API_KEY', 'client_id' => 'SINGAPAY_CLIENT_ID', 'client_secret' => 'SINGAPAY_CLIENT_SECRET', 'account_id' => 'SINGAPAY_ACCOUNT_ID'] as $key => $variable) {
            $this->components->twoColumnDetail($variable, filled(config("services.singapay.{$key}")) ? '<fg=green>terisi</>' : '<fg=red>kosong</>');
        }

        try {
            if (filled($this->option('create'))) {
                $accountId = $gateway->createAccount((string) $this->option('create'));
                $this->components->info("Akun dibuat. Isi SINGAPAY_ACCOUNT_ID={$accountId}");
            }

            $accounts = $gateway->accounts();
        } catch (PaymentGatewayException $exception) {
            $this->components->error('SingaPay menolak atau tidak bisa dihubungi: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Kredensial diterima SingaPay.');

        if ($accounts === []) {
            $this->components->warn('Belum ada akun. Buat dengan: php artisan readora:singapay --create="Readora"');

            return self::SUCCESS;
        }

        $this->table(['ID (SINGAPAY_ACCOUNT_ID)', 'Nama', 'Status', 'Jenis'], array_map(fn (array $account): array => [
            $account['id'],
            $account['name'],
            $account['status'],
            $account['account_type'] ?? '-',
        ], $accounts));

        $configured = (string) config('services.singapay.account_id');

        if ($configured !== '' && ! in_array($configured, array_column($accounts, 'id'), true)) {
            $this->components->warn('SINGAPAY_ACCOUNT_ID tidak ada di daftar akun di atas.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
