<?php

use App\Support\Campistas\MemberAge;
use Illuminate\Support\Carbon;

it('counts completed birthdays on the current local date', function () {
    $this->travelTo(Carbon::parse('2026-12-02 23:59:00'));

    expect(MemberAge::years(['data_nascimento' => '2000-12-03', 'Idade' => 8]))->toBe(25)
        ->and(MemberAge::years(['data_nascimento' => '2000-12-02']))->toBe(26)
        ->and(MemberAge::years(['data_nascimento' => '2026-12-02']))->toBe(0)
        ->and(MemberAge::years(['data_nascimento' => '2026-12-03']))->toBeNull()
        ->and(MemberAge::years(['data_nascimento' => '2026-02-31']))->toBeNull()
        ->and(MemberAge::years(['idade' => '0']))->toBe(0);

    $this->travel(1)->minute();
    expect(MemberAge::years(['data_nascimento' => '2000-12-03']))->toBe(26);
});
