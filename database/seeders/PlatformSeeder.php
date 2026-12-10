<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\SmsPackage;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        if (! Plan::exists()) {
            Plan::create(['name' => 'Basic', 'price' => 1500, 'duration_days' => 30, 'max_students' => 300, 'max_branches' => 1, 'sms_bonus' => 100, 'features' => "All modules\nSchool website\nEmail support", 'is_active' => true]);
            Plan::create(['name' => 'Standard', 'price' => 2500, 'duration_days' => 30, 'max_students' => 1000, 'max_branches' => 3, 'sms_bonus' => 300, 'features' => "All modules\nZKTeco attendance\nPhone support", 'is_active' => true]);
            Plan::create(['name' => 'Premium', 'price' => 4000, 'duration_days' => 30, 'max_students' => 0, 'max_branches' => 0, 'sms_bonus' => 1000, 'features' => "Unlimited students & branches\nPriority support\nFree setup & data entry help", 'is_active' => true]);
        }
        if (! SmsPackage::exists()) {
            SmsPackage::create(['name' => 'Starter', 'credits' => 1000, 'price' => 350, 'is_active' => true]);
            SmsPackage::create(['name' => 'Regular', 'credits' => 5000, 'price' => 1600, 'is_active' => true]);
            SmsPackage::create(['name' => 'Bulk', 'credits' => 10000, 'price' => 3000, 'is_active' => true]);
        }
        foreach (['trial_days' => 14, 'trial_sms' => 50, 'sms_method' => 'POST', 'sms_number_param' => 'number', 'sms_message_param' => 'message',
            'payment_instructions' => "bKash / Nagad (Personal): 01XXXXXXXXX\nSend money, then submit the Transaction ID."] as $k => $v) {
            if (PlatformSetting::where('key', $k)->doesntExist()) {
                PlatformSetting::put($k, $v);
            }
        }
    }
}
