<?php

namespace Database\Seeders;

use App\Models\Instruction;
use App\Models\User;
use App\Services\Workflow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Pilot logins plus sample cases dated relative to today, so deadlines look live.
 * For the real pilot, run only the users part:  php artisan db:seed --class=PilotUsersSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(Workflow $wf): void
    {
        $this->call(PilotUsersSeeder::class);

        $office = User::where('role', 'office')->first();
        $agent = fn (string $name) => User::where('name', $name)->value('id');
        $t = CarbonImmutable::today();

        $make = function (array $data, array $done, array $extra = []) use ($wf, $office, $t) {
            $i = Instruction::create($data + ['status' => 'active']);
            $wf->log($i, $office, 'Instruction received from '.$i->client.' ('.$i->client_ref.')', $i->received_on);
            $wf->createSteps($i);

            foreach ($extra['items'] ?? [] as $item) {
                $i->items()->create($item + ['captured_by' => $i->agent_id]);
            }

            foreach ($done as $key => $daysAgo) {
                $i->load('steps');
                $sale = $key === 'sale' ? ['buyer' => $extra['buyer'], 'sale_price' => $extra['sale_price']] : [];
                $note = $key === 'reg' ? 'Entered in register as '.$i->reg_no : ($sale ? 'Sold to '.$sale['buyer'].' for KSh '.number_format($sale['sale_price']) : null);
                $wf->complete($i, $i->step($key), $office, $note, $sale, $t->addDays($daysAgo));
            }

            if (isset($extra['charges'])) {
                $i->update(['charges' => $extra['charges']]);
            }
            foreach ($extra['expenses'] ?? [] as $e) {
                $i->expenses()->create($e);
            }

            return $i->fresh(['steps']);
        };

        $make([
            'reg_no' => 'ICN/'.$t->year.'/0001', 'source' => 'Letter of instruction', 'client' => 'Mwangaza Bank Ltd', 'client_ref' => 'MBL/REC/5521',
            'debtor' => 'Juma Hardware Enterprises', 'debtor_phone' => '0722 000 101', 'property_type' => 'movable',
            'description' => 'Hardware stock and one delivery vehicle', 'location' => 'Kariobangi North, Nairobi', 'amount' => 1240000,
            'received_on' => $t->subDays(12), 'agent_id' => $agent('Peter Otieno'),
        ], ['reg' => -12, 'proc' => -10], ['items' => [
            ['description' => 'Toyota Probox KDA 552Q, white', 'condition' => 'Fair, runs', 'value' => 450000],
            ['description' => 'Assorted roofing sheets, approx. 120 pcs', 'condition' => 'Good', 'value' => 210000],
            ['description' => 'Steel shelving units x6', 'condition' => 'Used', 'value' => 60000],
        ]]);

        $make([
            'reg_no' => 'ICN/'.$t->year.'/0002', 'source' => 'Court warrant', 'client' => 'Milimani Law Courts (decree holder: Tumaini Traders)', 'client_ref' => 'CMCC E1182 of '.$t->year,
            'debtor' => 'Faith Achieng Odhiambo', 'debtor_phone' => '0711 000 202', 'property_type' => 'movable',
            'description' => 'Household goods', 'location' => 'South C, Nairobi', 'amount' => 386500,
            'received_on' => $t->subDays(6), 'agent_id' => $agent('Grace Wanjiru'),
        ], ['reg' => -6, 'proc' => -5], ['items' => [
            ['description' => 'Samsung 55-inch television', 'condition' => 'Good', 'value' => 45000],
            ['description' => '7-seater sofa set', 'condition' => 'Fair', 'value' => 38000],
        ]]);

        $make([
            'reg_no' => 'ICN/'.$t->year.'/0003', 'source' => 'Letter of instruction', 'client' => 'Ufanisi SACCO', 'client_ref' => 'US/LEG/0442',
            'debtor' => 'Daniel Mutua Kioko', 'debtor_phone' => '0733 000 303', 'property_type' => 'immovable',
            'description' => 'Three-bedroom bungalow on 1/8 acre, Nakuru Municipality Block 4/1123', 'location' => 'Nakuru Municipality Block 4/1123',
            'amount' => 4800000, 'reserve' => 6500000, 'received_on' => $t->subDays(62), 'agent_id' => $agent('Samuel Kiprop'),
        ], ['reg' => -62, 'notif' => -59, 'n45' => -57, 'advert' => -8]);

        $truck = $make([
            'reg_no' => 'ICN/'.$t->year.'/0004', 'source' => 'Letter of instruction', 'client' => 'Mwangaza Bank Ltd', 'client_ref' => 'MBL/REC/5307',
            'debtor' => 'Kirinyaga Fresh Produce Ltd', 'debtor_phone' => '0700 000 404', 'property_type' => 'movable',
            'description' => 'Isuzu NQR truck KCK 418M', 'location' => 'Kerugoya', 'amount' => 1500000,
            'received_on' => $t->subDays(48), 'agent_id' => $agent('Peter Otieno'),
        ], ['reg' => -48, 'proc' => -46, 'remove' => -38, 'advert' => -33, 'sale' => -14, 'report' => -12], [
            'items' => [['description' => 'Isuzu NQR truck KCK 418M', 'condition' => 'Good, 2019 model', 'value' => 1100000]],
            'buyer' => 'Kevin Omondi', 'sale_price' => 980000, 'charges' => 98000,
            'expenses' => [
                ['label' => 'Towing to Nairobi yard', 'amount' => 18000, 'spent_on' => $t->subDays(38)],
                ['label' => 'Yard storage, 24 days', 'amount' => 12000, 'spent_on' => $t->subDays(14)],
                ['label' => 'Newspaper advert', 'amount' => 35000, 'spent_on' => $t->subDays(33)],
            ],
        ]);
        $wf->issueReceipt($truck, 'Kevin Omondi', 980000, 'Bank transfer', 'FT2611ICN0311', $office, $t->subDays(13));

        $make([
            'reg_no' => 'ICN/'.$t->year.'/0005', 'source' => 'Letter of instruction', 'client' => 'Pamoja Microfinance', 'client_ref' => 'PMF/22/889',
            'debtor' => 'Hassan Ali Mohamed', 'debtor_phone' => '0790 000 505', 'property_type' => 'movable',
            'description' => 'Salon equipment', 'location' => 'Nyali, Mombasa', 'amount' => 620000,
            'received_on' => $t->subDays(4), 'agent_id' => $agent('Samuel Kiprop'),
        ], ['reg' => -4]);

        $mill = $make([
            'reg_no' => 'ICN/'.$t->year.'/0006', 'source' => 'Letter of instruction', 'client' => 'Ufanisi SACCO', 'client_ref' => 'US/LEG/0431',
            'debtor' => 'Mary Njeri Kamau', 'debtor_phone' => '0722 000 606', 'property_type' => 'movable',
            'description' => 'Posho mill and generator', 'location' => 'Thika', 'amount' => 215000,
            'received_on' => $t->subDays(20), 'agent_id' => $agent('Grace Wanjiru'),
        ], ['reg' => -20], ['items' => [['description' => 'Posho mill, 15hp', 'condition' => 'Working', 'value' => 120000]]]);
        // Proclaimed 18 days ago and redeemed 3 days later, before the 7-day period ran out.
        // Set directly so the automatic expiry does not fire before the redemption.
        $on = $t->subDays(18);
        $mill->step('proc')->update(['done_on' => $on, 'done_by' => $office->id]);
        foreach (['proclamation', 'notice7'] as $kind) {
            $mill->documents()->create(['kind' => $kind, 'generated_by' => $office->id, 'created_at' => $on->setTime(9, 0)]);
        }
        $wf->log($mill, $office, 'Goods proclaimed & 7-day notice served', $on);
        $wf->redeem($mill, 236500, 21500, 'M-Pesa', 'SKL4XY92QA', $office, $t->subDays(15));
    }
}
