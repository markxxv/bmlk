<?php

namespace Tests\Feature;

use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\RelationManagers\StudentsRelationManager;
use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CourseStudentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_lists_only_paid_students_of_that_course(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $course = Course::create(['name' => ['fr' => 'Course A']]);
        $other = Course::create(['name' => ['fr' => 'Course B']]);
        $buyer = User::factory()->create(['name' => 'Marie Student', 'email' => 'marie@example.com']);

        $paid = $this->purchase($course, ['user_id' => $buyer->id, 'email' => null]);
        $guest = $this->purchase($course, ['email' => 'guest@example.com']);
        $pending = $this->purchase($course, ['status' => 'pending']);
        $refunded = $this->purchase($course, ['status' => 'refunded']);
        $manual = $this->purchase($course, ['granted_manually' => true, 'amount_cents' => 0]);
        $otherPaid = $this->purchase($other);

        Livewire::test(StudentsRelationManager::class, [
            'ownerRecord' => $course,
            'pageClass' => EditCourse::class,
        ])
            ->assertCanSeeTableRecords([$paid, $guest])
            ->assertCanNotSeeTableRecords([$pending, $refunded, $manual, $otherPaid])
            ->assertSee('Marie Student')
            ->assertSee('marie@example.com')
            ->assertSee('guest@example.com')
            ->searchTable('marie@example.com')
            ->assertCanSeeTableRecords([$paid])
            ->assertCanNotSeeTableRecords([$guest]);
    }

    private function purchase(Course $course, array $attributes = []): CoursePurchase
    {
        return CoursePurchase::create($attributes + [
            'course_id' => $course->id,
            'email' => Str::random(12).'@example.com',
            'status' => 'paid',
            'amount_cents' => 15000,
            'access_token' => Str::random(64),
            'paid_at' => now(),
        ]);
    }
}
