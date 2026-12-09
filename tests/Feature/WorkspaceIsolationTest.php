<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_only_read_clients_from_their_workspace(): void
    {
        $firstWorkspace = Workspace::create(['name' => 'Office One', 'status' => 'paid']);
        $secondWorkspace = Workspace::create(['name' => 'Office Two', 'status' => 'paid']);
        $firstUser = $this->userInWorkspace($firstWorkspace);
        $secondUser = $this->userInWorkspace($secondWorkspace);

        $this->actingAs($firstUser);
        $firstClient = Client::create(['name' => 'First office client']);

        $this->actingAs($secondUser);
        $secondClient = Client::create(['name' => 'Second office client']);

        $this->assertSame(
            [$secondClient->id],
            Client::query()->pluck('id')->all()
        );

        $this->actingAs($firstUser)
            ->get('/clients/' . $secondClient->id)
            ->assertNotFound();

        $this->assertDatabaseHas('clients', [
            'id' => $firstClient->id,
            'workspace_id' => $firstWorkspace->id,
        ]);
    }

    public function test_suspended_workspace_cannot_access_the_office_dashboard(): void
    {
        $workspace = Workspace::create(['name' => 'Suspended office', 'status' => 'suspended']);
        $user = $this->userInWorkspace($workspace);

        $this->actingAs($user)
            ->get('/')
            ->assertForbidden();
    }

    public function test_workspace_admin_routes_are_denied_to_regular_users(): void
    {
        $workspace = Workspace::create(['name' => 'Office', 'status' => 'paid']);
        $user = $this->userInWorkspace($workspace, [
            'email' => 'lawyer@example.com',
        ]);

        $this->actingAs($user)
            ->get('/admin/workspaces')
            ->assertForbidden();
    }

    public function test_database_platform_admin_can_access_the_admin_panel_without_email_config(): void
    {
        $workspace = Workspace::create(['name' => 'Office', 'status' => 'paid']);
        $user = $this->userInWorkspace($workspace);
        $user->is_platform_admin = true;
        $user->save();

        $this->actingAs($user)
            ->get('/admin/workspaces')
            ->assertOk();
    }

    public function test_platform_admin_can_change_their_own_password_from_the_admin_panel(): void
    {
        $workspace = Workspace::create(['name' => 'Office', 'status' => 'paid']);
        $user = $this->userInWorkspace($workspace, [
            'password' => Hash::make('CurrentPassword123'),
        ]);
        $user->is_platform_admin = true;
        $user->save();

        $this->actingAs($user)
            ->put('/admin/password', [
                'current_password' => 'CurrentPassword123',
                'password' => 'NewPassword456',
                'password_confirmation' => 'NewPassword456',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewPassword456', $user->fresh()->password));
    }

    public function test_office_settings_update_only_the_current_workspace_primary_color(): void
    {
        $firstWorkspace = Workspace::create(['name' => 'Office One', 'status' => 'paid']);
        $secondWorkspace = Workspace::create(['name' => 'Office Two', 'status' => 'paid']);
        $user = $this->userInWorkspace($firstWorkspace);

        $this->actingAs($user)
            ->post('/settings/office', [
                'office_name' => 'Office One',
                'primary_color' => '#123456',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('workspaces', [
            'id' => $firstWorkspace->id,
            'primary_color' => '#123456',
        ]);
        $this->assertDatabaseHas('workspaces', [
            'id' => $secondWorkspace->id,
            'primary_color' => '#d4af37',
        ]);

        $this->from('/settings')
            ->post('/settings/office', [
                'office_name' => 'Office One',
                'primary_color' => 'red',
            ])
            ->assertSessionHasErrors('primary_color');

        $this->assertDatabaseHas('workspaces', [
            'id' => $firstWorkspace->id,
            'primary_color' => '#123456',
        ]);
    }

    private function userInWorkspace(Workspace $workspace, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->workspace_id = $workspace->id;
        $user->save();

        return $user;
    }
}
