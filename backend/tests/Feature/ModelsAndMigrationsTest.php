<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Contact;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Goal;
use App\Models\Note;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\ProfileSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ModelsAndMigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_expected_tables_exist(): void
    {
        $tables = [
            'users',
            'personal_access_tokens',
            'profiles',
            'categories',
            'goals',
            'tasks',
            'subtasks',
            'projects',
            'skills',
            'experiences',
            'education',
            'certificates',
            'notes',
            'contacts',
            'activity_logs',
            'settings',
            'schedules',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }

        $this->assertTrue(Schema::hasColumn('tasks', 'project_id'));
    }

    public function test_all_models_support_fillable_casts_relationships_and_scopes(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');
        $this->assertNotEmpty($token->plainTextToken);

        $profile = Profile::create([
            'user_id' => $user->id,
            'full_name' => 'Jane Developer',
            'headline' => 'Full-Stack Engineer',
            'social_links' => ['github' => 'https://github.com/jane'],
            'years_of_experience' => 5,
            'is_public' => true,
        ]);
        $this->assertSame($user->id, $profile->user->id);
        $this->assertSame(['github' => 'https://github.com/jane'], $profile->social_links);
        $this->assertCount(1, Profile::public()->get());

        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Web Apps',
            'slug' => 'web-apps',
            'type' => 'project',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->assertCount(1, Category::active()->ofType('project')->ordered()->get());

        $goal = Goal::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Ship Portfolio v1',
            'progress' => 50,
            'target_value' => 10,
            'current_value' => 5,
            'is_pinned' => true,
        ]);
        $this->assertTrue($goal->is_pinned);
        $this->assertCount(1, Goal::pinned()->get());

        $project = Project::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'goal_id' => $goal->id,
            'title' => 'Developer Portfolio',
            'slug' => 'developer-portfolio',
            'tech_stack' => ['Laravel', 'Vue 3', 'TypeScript'],
            'gallery' => ['/images/home.png'],
            'is_featured' => true,
            'is_published' => true,
            'sort_order' => 1,
        ]);
        $this->assertSame(['Laravel', 'Vue 3', 'TypeScript'], $project->tech_stack);
        $this->assertCount(1, Project::published()->featured()->ordered()->get());

        $task = Task::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'goal_id' => $goal->id,
            'project_id' => $project->id,
            'title' => 'Design API endpoints',
            'tags' => ['backend', 'api'],
            'due_date' => '2026-12-15',
            'is_recurring' => false,
        ]);
        $this->assertSame($project->id, $task->project->id);
        $this->assertSame($goal->id, $task->goal->id);

        $subtask = Subtask::create([
            'task_id' => $task->id,
            'title' => 'Write models and migrations',
            'is_completed' => true,
            'sort_order' => 1,
        ]);
        $this->assertTrue($subtask->is_completed);
        $this->assertCount(1, $task->subtasks);

        $skill = Skill::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Laravel',
            'slug' => 'laravel',
            'proficiency' => 95,
            'years_of_experience' => 4.5,
            'is_featured' => true,
            'is_published' => true,
        ]);
        $this->assertSame($category->id, $skill->category->id);
        $this->assertCount(1, Skill::published()->featured()->get());

        $experience = Experience::create([
            'user_id' => $user->id,
            'company' => 'Acme Corp',
            'position' => 'Senior Engineer',
            'start_date' => '2023-01-01',
            'is_current' => true,
            'highlights' => ['Built REST APIs'],
            'tech_stack' => ['PHP', 'MySQL'],
            'is_published' => true,
        ]);
        $this->assertTrue($experience->is_current);
        $this->assertCount(1, $user->experiences);

        $education = Education::create([
            'user_id' => $user->id,
            'institution' => 'State University',
            'degree' => 'B.Sc.',
            'field_of_study' => 'Computer Science',
            'start_date' => '2018-09-01',
            'end_date' => '2022-06-01',
            'activities' => ['ACM Club'],
            'is_published' => true,
        ]);
        $this->assertSame('education', $education->getTable());
        $this->assertCount(1, $user->education);

        $certificate = Certificate::create([
            'user_id' => $user->id,
            'name' => 'AWS Certified Developer',
            'issuing_organization' => 'AWS',
            'does_not_expire' => false,
            'skills' => ['AWS', 'Cloud'],
            'is_published' => true,
        ]);
        $this->assertCount(1, $user->certificates);
        $this->assertSame(['AWS', 'Cloud'], $certificate->skills);

        $note = Note::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'goal_id' => $goal->id,
            'project_id' => $project->id,
            'task_id' => $task->id,
            'title' => 'Architecture Notes',
            'slug' => 'architecture-notes',
            'content' => 'Initial schema design.',
            'tags' => ['architecture'],
            'is_pinned' => true,
            'is_archived' => false,
            'is_public' => false,
        ]);
        $this->assertCount(1, Note::pinned()->active()->get());
        $this->assertSame($project->id, $note->project->id);

        $contact = Contact::create([
            'user_id' => $user->id,
            'name' => 'Recruiter',
            'email' => 'recruiter@example.com',
            'message' => 'Let us talk!',
            'status' => 'unread',
        ]);
        $this->assertCount(1, Contact::unread()->get());
        $this->assertSame($user->id, $contact->user->id);

        $activity = ActivityLog::create([
            'user_id' => $user->id,
            'log_name' => 'portfolio',
            'action' => 'created',
            'description' => 'Created Developer Portfolio project',
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'properties' => ['slug' => $project->slug],
        ]);
        $this->assertInstanceOf(Project::class, $activity->subject);
        $this->assertCount(1, ActivityLog::inLog('portfolio')->get());

        $boolSetting = Setting::create([
            'user_id' => $user->id,
            'group' => 'theme',
            'key' => 'dark_mode',
            'value' => 'true',
            'type' => 'boolean',
            'is_public' => true,
        ]);
        $jsonSetting = Setting::create([
            'user_id' => $user->id,
            'group' => 'seo',
            'key' => 'keywords',
            'value' => json_encode(['portfolio', 'laravel']),
            'type' => 'json',
            'is_public' => true,
        ]);

        $this->assertTrue($boolSetting->typedValue());
        $this->assertSame(['portfolio', 'laravel'], $jsonSetting->typedValue());
        $this->assertCount(2, Setting::public()->get());
        $this->assertCount(1, Setting::inGroup('theme')->get());
        $this->assertSame($profile->id, $user->profile->id);
        $this->assertCount(1, $user->categories);
        $this->assertCount(1, $user->goals);
        $this->assertCount(1, $user->tasks);
        $this->assertCount(1, $user->projects);
        $this->assertCount(1, $user->skills);
        $this->assertCount(1, $user->notes);
        $this->assertCount(1, $user->contacts);
        $this->assertCount(1, $user->activityLogs);
        $this->assertCount(2, $user->settings);
    }

    public function test_migrations_can_roll_back_and_remigrate(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1])->assertExitCode(0);
        $this->assertFalse(Schema::hasTable('task_attachments'));
        $this->assertTrue(Schema::hasTable('telegram_connections'));

        $this->artisan('migrate:rollback', ['--step' => 1])->assertExitCode(0);
        $this->assertFalse(Schema::hasTable('telegram_connections'));
        $this->assertTrue(Schema::hasTable('monthly_reviews'));

        $this->artisan('migrate:rollback', ['--step' => 1])->assertExitCode(0);
        $this->assertFalse(Schema::hasTable('monthly_reviews'));
        $this->assertTrue(Schema::hasTable('schedules'));

        $this->artisan('migrate:rollback', ['--step' => 1])->assertExitCode(0);
        $this->assertFalse(Schema::hasTable('schedules'));
        $this->assertTrue(Schema::hasColumn('tasks', 'project_id'));

        $this->artisan('migrate:rollback', ['--step' => 1])->assertExitCode(0);
        $this->assertTrue(Schema::hasTable('tasks'));
        $this->assertFalse(Schema::hasColumn('tasks', 'project_id'));

        $this->artisan('migrate:rollback')->assertExitCode(0);
        $this->assertFalse(Schema::hasTable('profiles'));

        $this->artisan('migrate')->assertExitCode(0);
        $this->assertTrue(Schema::hasTable('profiles'));
        $this->assertTrue(Schema::hasColumn('tasks', 'project_id'));
        $this->assertTrue(Schema::hasTable('schedules'));
        $this->assertTrue(Schema::hasTable('monthly_reviews'));
        $this->assertTrue(Schema::hasTable('telegram_connections'));
        $this->assertTrue(Schema::hasTable('task_attachments'));
    }

    public function test_user_and_profile_seeders_preserve_updated_credentials_across_boots(): void
    {
        config()->set('services.admin', [
            'name' => 'Owner',
            'email' => 'owner-boot@example.com',
            'password' => 'initial1234',
        ]);

        $this->seed(UserSeeder::class);
        $this->seed(ProfileSeeder::class);

        $user = User::where('email', 'owner-boot@example.com')->firstOrFail();
        $user->update([
            'name' => 'Custom Admin',
            'password' => Hash::make('updated-secret-999'),
        ]);

        $this->seed(UserSeeder::class);
        $this->seed(ProfileSeeder::class);

        $reloaded = User::where('email', 'owner-boot@example.com')->firstOrFail();
        $this->assertSame('Custom Admin', $reloaded->name);
        $this->assertTrue(Hash::check('updated-secret-999', $reloaded->password));
        $this->assertSame(1, User::where('email', 'owner-boot@example.com')->count());
        $this->assertSame(1, Profile::where('user_id', $reloaded->id)->count());
    }
}
