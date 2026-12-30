<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\DelegationRequest;
use Illuminate\Console\Command;

// Removes the delegate's ID details once the keep period (5 years, or longer if extended) has passed.
// The request itself stays, so counts and dates remain true; only the personal ID details are removed.
class PurgeDelegationDetails extends Command
{
    protected $signature = 'delegations:purge-details {--dry-run : Only count, change nothing}';

    protected $description = "Remove delegates' ID details from delegated gadget requests past their keep period";

    public function handle(): int
    {
        $query = DelegationRequest::query()
            ->whereNotNull('retain_until')->where('retain_until', '<', today())
            ->where(fn ($w) => $w->where('status', '!=', 'active')->orWhere('expires_at', '<=', now()))
            ->where(fn ($w) => $w->whereNotNull('delegate_id_number')->orWhereNotNull('delegate_phone'));

        $count = (clone $query)->count();

        if ($this->option('dry-run')) {
            $this->info("{$count} request(s) would be cleaned.");

            return self::SUCCESS;
        }

        $query->update(['delegate_id_type' => null, 'delegate_id_number' => null, 'delegate_phone' => null]);

        if ($count > 0) {
            AuditLog::record('delegation_details_purged', "{$count} delegated request(s) past their keep period had the delegate's ID details removed.", ['count' => $count]);
        }

        $this->info("{$count} request(s) cleaned.");

        return self::SUCCESS;
    }
}