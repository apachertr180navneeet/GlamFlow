<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\Customer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MarketingNotificationService
{
    public function renderTemplate(string $body, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $body = str_replace('{{' . $key . '}}', (string) $value, $body);
        }

        return $body;
    }

    /**
     * Dispatch a campaign to matching customers and record delivery logs.
     */
    public function dispatchCampaign(Campaign $campaign): Campaign
    {
        return DB::transaction(function () use ($campaign) {
            $campaign->loadMissing('template');
            $customers = $this->resolveAudience($campaign);
            $templateBody = $campaign->template?->body ?? 'Hello {{customer_name}}, visit us for exclusive offers!';

            $sentCount = 0;
            foreach ($customers as $customer) {
                $recipient = $campaign->channel === 'email' ? $customer->email : $customer->mobile;
                if (empty($recipient)) {
                    continue;
                }

                $message = $this->renderTemplate($templateBody, [
                    'customer_name' => $customer->name,
                ]);

                CampaignLog::create([
                    'campaign_id' => $campaign->id,
                    'customer_id' => $customer->id,
                    'channel' => $campaign->channel,
                    'recipient' => $recipient,
                    'rendered_message' => $message,
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                $sentCount++;
            }

            $campaign->update([
                'status' => 'sent',
                'sent_at' => now(),
                'total_recipients' => $customers->count(),
                'sent_count' => $sentCount,
            ]);

            return $campaign->fresh('logs');
        });
    }

    private function resolveAudience(Campaign $campaign): Collection
    {
        $query = Customer::query()
            ->where('company_id', $campaign->company_id)
            ->when($campaign->branch_id, fn ($q) => $q->where('branch_id', $campaign->branch_id));

        return match ($campaign->campaign_type) {
            'birthday' => $query->whereMonth('dob', now()->month)->whereDay('dob', now()->day)->get(),
            'anniversary' => $query->whereMonth('anniversary_date', now()->month)->whereDay('anniversary_date', now()->day)->get(),
            'inactive' => $query->whereDoesntHave('appointments', fn ($q) => $q->where('appointment_date', '>=', now()->subDays(60)))->get(),
            default => $query->get(),
        };
    }
}
