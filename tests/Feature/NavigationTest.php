<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function menus(): array
    {
        $staff = ['dashboard', 'chat.index', 'requests.index', 'shifts.index', 'policies.index', 'telegram.index'];
        $manager = [...$staff, 'employees.index', 'attendance.index', 'departments.index', 'emails.index'];

        return [
            'staff' => ['staff@alora.demo', $staff],
            'manager' => ['manager@alora.demo', $manager],
            'hr admin' => ['admin@alora.demo', [...$manager, 'payroll.index', 'statutory-rates.index', 'audit.index', 'fuzzy.index']],
        ];
    }

    /**
     * @param  list<string>  $expectedRoutes
     */
    #[DataProvider('menus')]
    public function test_every_menu_item_opens_and_marks_the_current_page(string $email, array $expectedRoutes): void
    {
        $user = User::where('email', $email)->firstOrFail();
        $items = collect(app(NavigationService::class)->for($user)['navigation'])->flatten(1);

        $this->assertEqualsCanonicalizing($expectedRoutes, $items->pluck('route')->all());

        foreach ($items as $item) {
            $this->actingAs($user)->get(route($item['route']))
                ->assertOk()
                ->assertSeeInOrder(['href="'.route($item['route']).'"', 'aria-current="page"', $item['label']], false);
        }
    }

    public function test_payroll_page_lists_drafts_for_hr_admin_only(): void
    {
        $draft = ActionRequest::where('action_type', 'payroll_draft')->firstOrFail();

        $this->actingAs(User::where('email', 'admin@alora.demo')->firstOrFail())
            ->get(route('payroll.index'))
            ->assertOk()
            ->assertSee(route('actions.show', $draft));

        foreach (['staff@alora.demo', 'manager@alora.demo'] as $email) {
            $this->assertNotSame(200, $this->actingAs(User::where('email', $email)->firstOrFail())->get(route('payroll.index'))->status());
        }
    }
}
