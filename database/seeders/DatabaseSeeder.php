<?php

namespace Database\Seeders;

use App\Inventory\ReserveStock;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(ReserveStock $reserve): void
    {
        $password = Hash::make('password');

        $users = [];
        foreach ([
            ['Admin', 'admin@inventory.test', true],
            ['Alice', 'alice@inventory.test', false],
            ['Bob', 'bob@inventory.test', false],
            ['Carol', 'carol@inventory.test', false],
        ] as [$name, $email, $isAdmin]) {
            $user = User::query()->updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);
            $user->forceFill(['is_admin' => $isAdmin])->save();
            $users[$name] = $user;
        }

        $locations = collect([
            'CAI' => 'Cairo warehouse',
            'ALX' => 'Alexandria store',
            'MAN' => 'Mansoura store',
        ])->map(fn ($name, $code) => Location::query()->updateOrCreate(['code' => $code], ['name' => $name]));

        $stock = [
            ['KB-MECH-01', 'Mechanical keyboard', ['CAI' => 24, 'ALX' => 8, 'MAN' => 5]],
            ['MS-ERGO-02', 'Ergonomic mouse', ['CAI' => 40, 'ALX' => 12]],
            ['MON-27-04', '27 inch monitor', ['CAI' => 6, 'MAN' => 3]],
            ['HUB-USBC-07', 'USB-C hub', ['CAI' => 60, 'ALX' => 25, 'MAN' => 14]],
            ['DESK-LAMP-09', 'Desk lamp', ['ALX' => 9]],
            ['EDITION-LAST-01', 'Limited edition notebook (last unit)', ['CAI' => 1]],
        ];

        foreach ($stock as [$sku, $name, $perLocation]) {
            $product = Product::query()->updateOrCreate(['sku' => $sku], ['name' => $name]);

            foreach ($perLocation as $code => $onHand) {
                StockLevel::query()->updateOrCreate(
                    ['product_id' => $product->id, 'location_id' => $locations[$code]->id],
                    ['on_hand' => $onHand, 'reserved' => 0],
                );
            }
        }

        if (\App\Models\Reservation::query()->exists()) {
            return;
        }

        $level = fn (string $sku, string $code) => StockLevel::query()
            ->whereHas('product', fn ($q) => $q->where('sku', $sku))
            ->whereHas('location', fn ($q) => $q->where('code', $code))
            ->firstOrFail();

        $reserve->handle($level('KB-MECH-01', 'CAI'), 3, $users['Alice'], null, 900);
        $reserve->handle($level('MON-27-04', 'CAI'), 2, $users['Bob'], null, 900);
        $reserve->handle($level('KB-MECH-01', 'ALX'), 1, $users['Carol'], null, 900);
    }
}
