<?php

namespace Database\Seeders;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    /**
     * Default weekly school timetable and daily routine blocks.
     *
     * @return list<array<string, mixed>>
     */
    public static function defaultEntries(): array
    {
        return [
            // 8:00 AM
            ['title' => 'Mathematics', 'subtitle' => 'Room 101', 'location' => 'Room 101', 'schedule_group' => 'school', 'day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '09:00', 'category' => 'Core Class', 'color' => 'emerald', 'spans_all_days' => false, 'sort_order' => 1],
            ['title' => 'Physics', 'subtitle' => 'Room 203', 'location' => 'Room 203', 'schedule_group' => 'school', 'day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '09:00', 'category' => 'Science', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 2],
            ['title' => 'English', 'subtitle' => 'Room 105', 'location' => 'Room 105', 'schedule_group' => 'school', 'day_of_week' => 3, 'start_time' => '08:00', 'end_time' => '09:00', 'category' => 'Humanities', 'color' => 'amber', 'spans_all_days' => false, 'sort_order' => 3],
            ['title' => 'Chemistry', 'subtitle' => 'Room 204', 'location' => 'Room 204', 'schedule_group' => 'school', 'day_of_week' => 4, 'start_time' => '08:00', 'end_time' => '09:00', 'category' => 'Science', 'color' => 'violet', 'spans_all_days' => false, 'sort_order' => 4],
            ['title' => 'Mathematics', 'subtitle' => 'Room 101', 'location' => 'Room 101', 'schedule_group' => 'school', 'day_of_week' => 5, 'start_time' => '08:00', 'end_time' => '09:00', 'category' => 'Core Class', 'color' => 'emerald', 'spans_all_days' => false, 'sort_order' => 5],

            // 9:00 AM
            ['title' => 'English', 'subtitle' => 'Room 105', 'location' => 'Room 105', 'schedule_group' => 'school', 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00', 'category' => 'Humanities', 'color' => 'amber', 'spans_all_days' => false, 'sort_order' => 6],
            ['title' => 'Mathematics', 'subtitle' => 'Room 101', 'location' => 'Room 101', 'schedule_group' => 'school', 'day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '10:00', 'category' => 'Core Class', 'color' => 'emerald', 'spans_all_days' => false, 'sort_order' => 7],
            ['title' => 'Physics', 'subtitle' => 'Room 203', 'location' => 'Room 203', 'schedule_group' => 'school', 'day_of_week' => 3, 'start_time' => '09:00', 'end_time' => '10:00', 'category' => 'Science', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 8],
            ['title' => 'English', 'subtitle' => 'Room 105', 'location' => 'Room 105', 'schedule_group' => 'school', 'day_of_week' => 4, 'start_time' => '09:00', 'end_time' => '10:00', 'category' => 'Humanities', 'color' => 'amber', 'spans_all_days' => false, 'sort_order' => 9],
            ['title' => 'Chemistry', 'subtitle' => 'Room 204', 'location' => 'Room 204', 'schedule_group' => 'school', 'day_of_week' => 5, 'start_time' => '09:00', 'end_time' => '10:00', 'category' => 'Science', 'color' => 'violet', 'spans_all_days' => false, 'sort_order' => 10],

            // 10:00 AM
            ['title' => 'Physics', 'subtitle' => 'Room 203', 'location' => 'Room 203', 'schedule_group' => 'school', 'day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '11:00', 'category' => 'Science', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 11],
            ['title' => 'Chemistry', 'subtitle' => 'Room 204', 'location' => 'Room 204', 'schedule_group' => 'school', 'day_of_week' => 2, 'start_time' => '10:00', 'end_time' => '11:00', 'category' => 'Science', 'color' => 'violet', 'spans_all_days' => false, 'sort_order' => 12],
            ['title' => 'Mathematics', 'subtitle' => 'Room 101', 'location' => 'Room 101', 'schedule_group' => 'school', 'day_of_week' => 3, 'start_time' => '10:00', 'end_time' => '11:00', 'category' => 'Core Class', 'color' => 'emerald', 'spans_all_days' => false, 'sort_order' => 13],
            ['title' => 'Physics', 'subtitle' => 'Room 203', 'location' => 'Room 203', 'schedule_group' => 'school', 'day_of_week' => 4, 'start_time' => '10:00', 'end_time' => '11:00', 'category' => 'Science', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 14],
            ['title' => 'English', 'subtitle' => 'Room 105', 'location' => 'Room 105', 'schedule_group' => 'school', 'day_of_week' => 5, 'start_time' => '10:00', 'end_time' => '11:00', 'category' => 'Humanities', 'color' => 'amber', 'spans_all_days' => false, 'sort_order' => 15],

            // 11:00 AM
            ['title' => 'Chemistry', 'subtitle' => 'Room 204', 'location' => 'Room 204', 'schedule_group' => 'school', 'day_of_week' => 1, 'start_time' => '11:00', 'end_time' => '12:00', 'category' => 'Science', 'color' => 'violet', 'spans_all_days' => false, 'sort_order' => 16],
            ['title' => 'English', 'subtitle' => 'Room 105', 'location' => 'Room 105', 'schedule_group' => 'school', 'day_of_week' => 2, 'start_time' => '11:00', 'end_time' => '12:00', 'category' => 'Humanities', 'color' => 'amber', 'spans_all_days' => false, 'sort_order' => 17],
            ['title' => 'Chemistry', 'subtitle' => 'Room 204', 'location' => 'Room 204', 'schedule_group' => 'school', 'day_of_week' => 3, 'start_time' => '11:00', 'end_time' => '12:00', 'category' => 'Science', 'color' => 'violet', 'spans_all_days' => false, 'sort_order' => 18],
            ['title' => 'Mathematics', 'subtitle' => 'Room 101', 'location' => 'Room 101', 'schedule_group' => 'school', 'day_of_week' => 4, 'start_time' => '11:00', 'end_time' => '12:00', 'category' => 'Core Class', 'color' => 'emerald', 'spans_all_days' => false, 'sort_order' => 19],
            ['title' => 'Physics', 'subtitle' => 'Room 203', 'location' => 'Room 203', 'schedule_group' => 'school', 'day_of_week' => 5, 'start_time' => '11:00', 'end_time' => '12:00', 'category' => 'Science', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 20],

            // 12:00 PM Shared Lunch Break
            ['title' => 'Lunch Break', 'subtitle' => 'Cafeteria & Courtyard', 'location' => 'Cafeteria', 'schedule_group' => 'school', 'day_of_week' => null, 'start_time' => '12:00', 'end_time' => '13:00', 'category' => 'Break', 'color' => 'slate', 'spans_all_days' => true, 'sort_order' => 21],

            // 1:00 PM
            ['title' => 'Computer', 'subtitle' => 'Lab 1', 'location' => 'Lab 1', 'schedule_group' => 'school', 'day_of_week' => 1, 'start_time' => '13:00', 'end_time' => '14:00', 'category' => 'Lab', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 22],
            ['title' => 'Mathematics', 'subtitle' => 'Room 101', 'location' => 'Room 101', 'schedule_group' => 'school', 'day_of_week' => 2, 'start_time' => '13:00', 'end_time' => '14:00', 'category' => 'Core Class', 'color' => 'emerald', 'spans_all_days' => false, 'sort_order' => 23],
            ['title' => 'English', 'subtitle' => 'Room 105', 'location' => 'Room 105', 'schedule_group' => 'school', 'day_of_week' => 3, 'start_time' => '13:00', 'end_time' => '14:00', 'category' => 'Humanities', 'color' => 'amber', 'spans_all_days' => false, 'sort_order' => 24],
            ['title' => 'Computer', 'subtitle' => 'Lab 1', 'location' => 'Lab 1', 'schedule_group' => 'school', 'day_of_week' => 4, 'start_time' => '13:00', 'end_time' => '14:00', 'category' => 'Lab', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 25],
            ['title' => 'Mathematics', 'subtitle' => 'Room 101', 'location' => 'Room 101', 'schedule_group' => 'school', 'day_of_week' => 5, 'start_time' => '13:00', 'end_time' => '14:00', 'category' => 'Core Class', 'color' => 'emerald', 'spans_all_days' => false, 'sort_order' => 26],

            // 2:00 PM
            ['title' => 'Sports', 'subtitle' => 'Ground', 'location' => 'Ground', 'schedule_group' => 'school', 'day_of_week' => 1, 'start_time' => '14:00', 'end_time' => '15:00', 'category' => 'Athletics', 'color' => 'rose', 'spans_all_days' => false, 'sort_order' => 27],
            ['title' => 'Physics', 'subtitle' => 'Room 203', 'location' => 'Room 203', 'schedule_group' => 'school', 'day_of_week' => 2, 'start_time' => '14:00', 'end_time' => '15:00', 'category' => 'Science', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 28],
            ['title' => 'Library', 'subtitle' => 'Room 301', 'location' => 'Room 301', 'schedule_group' => 'school', 'day_of_week' => 3, 'start_time' => '14:00', 'end_time' => '15:00', 'category' => 'Reading', 'color' => 'cyan', 'spans_all_days' => false, 'sort_order' => 29],
            ['title' => 'Chemistry', 'subtitle' => 'Room 204', 'location' => 'Room 204', 'schedule_group' => 'school', 'day_of_week' => 4, 'start_time' => '14:00', 'end_time' => '15:00', 'category' => 'Science', 'color' => 'violet', 'spans_all_days' => false, 'sort_order' => 30],
            ['title' => 'Sports', 'subtitle' => 'Ground', 'location' => 'Ground', 'schedule_group' => 'school', 'day_of_week' => 5, 'start_time' => '14:00', 'end_time' => '15:00', 'category' => 'Athletics', 'color' => 'rose', 'spans_all_days' => false, 'sort_order' => 31],

            // 3:00 PM Counseling & 4:00 PM Study Hall
            ['title' => 'Counseling', 'subtitle' => 'Room 302', 'location' => 'Room 302', 'schedule_group' => 'school', 'day_of_week' => 1, 'start_time' => '15:00', 'end_time' => '16:00', 'category' => 'Advisory', 'color' => 'slate', 'spans_all_days' => false, 'sort_order' => 32],
            ['title' => 'Counseling', 'subtitle' => 'Room 302', 'location' => 'Room 302', 'schedule_group' => 'school', 'day_of_week' => 2, 'start_time' => '15:00', 'end_time' => '16:00', 'category' => 'Advisory', 'color' => 'slate', 'spans_all_days' => false, 'sort_order' => 33],
            ['title' => 'Counseling', 'subtitle' => 'Room 302', 'location' => 'Room 302', 'schedule_group' => 'school', 'day_of_week' => 3, 'start_time' => '15:00', 'end_time' => '16:00', 'category' => 'Advisory', 'color' => 'slate', 'spans_all_days' => false, 'sort_order' => 34],
            ['title' => 'Counseling', 'subtitle' => 'Room 302', 'location' => 'Room 302', 'schedule_group' => 'school', 'day_of_week' => 4, 'start_time' => '15:00', 'end_time' => '16:00', 'category' => 'Advisory', 'color' => 'slate', 'spans_all_days' => false, 'sort_order' => 35],
            ['title' => 'Counseling', 'subtitle' => 'Room 302', 'location' => 'Room 302', 'schedule_group' => 'school', 'day_of_week' => 5, 'start_time' => '15:00', 'end_time' => '16:00', 'category' => 'Advisory', 'color' => 'slate', 'spans_all_days' => false, 'sort_order' => 36],

            ['title' => 'Study Hall', 'subtitle' => 'Room 303', 'location' => 'Room 303', 'schedule_group' => 'school', 'day_of_week' => 1, 'start_time' => '16:00', 'end_time' => '17:00', 'category' => 'Study', 'color' => 'cyan', 'spans_all_days' => false, 'sort_order' => 37],
            ['title' => 'Study Hall', 'subtitle' => 'Room 303', 'location' => 'Room 303', 'schedule_group' => 'school', 'day_of_week' => 2, 'start_time' => '16:00', 'end_time' => '17:00', 'category' => 'Study', 'color' => 'cyan', 'spans_all_days' => false, 'sort_order' => 38],
            ['title' => 'Study Hall', 'subtitle' => 'Room 303', 'location' => 'Room 303', 'schedule_group' => 'school', 'day_of_week' => 3, 'start_time' => '16:00', 'end_time' => '17:00', 'category' => 'Study', 'color' => 'cyan', 'spans_all_days' => false, 'sort_order' => 39],
            ['title' => 'Study Hall', 'subtitle' => 'Room 303', 'location' => 'Room 303', 'schedule_group' => 'school', 'day_of_week' => 4, 'start_time' => '16:00', 'end_time' => '17:00', 'category' => 'Study', 'color' => 'cyan', 'spans_all_days' => false, 'sort_order' => 40],
            ['title' => 'Study Hall', 'subtitle' => 'Room 303', 'location' => 'Room 303', 'schedule_group' => 'school', 'day_of_week' => 5, 'start_time' => '16:00', 'end_time' => '17:00', 'category' => 'Study', 'color' => 'cyan', 'spans_all_days' => false, 'sort_order' => 41],

            // Daily Routine / Evening & Weekend Blocks
            ['title' => 'Morning Workout & Breakfast', 'subtitle' => 'Daily Energizer', 'location' => 'Home Gym', 'schedule_group' => 'daily', 'day_of_week' => null, 'start_time' => '06:30', 'end_time' => '07:30', 'category' => 'Health', 'color' => 'emerald', 'spans_all_days' => true, 'sort_order' => 42],
            ['title' => 'Full-Stack Project Sprint', 'subtitle' => 'Laravel & Vue Build', 'location' => 'Desk Studio', 'schedule_group' => 'daily', 'day_of_week' => 1, 'start_time' => '18:00', 'end_time' => '19:30', 'category' => 'Coding', 'color' => 'blue', 'spans_all_days' => false, 'sort_order' => 43],
            ['title' => 'Algorithm & LeetCode Practice', 'subtitle' => 'Problem Solving', 'location' => 'Desk Studio', 'schedule_group' => 'daily', 'day_of_week' => 3, 'start_time' => '18:00', 'end_time' => '19:30', 'category' => 'Study', 'color' => 'violet', 'spans_all_days' => false, 'sort_order' => 44],
            ['title' => 'Weekend Capstone Review', 'subtitle' => 'Portfolio Polish & Notes', 'location' => 'Home Studio', 'schedule_group' => 'daily', 'day_of_week' => 6, 'start_time' => '10:00', 'end_time' => '12:00', 'category' => 'Review', 'color' => 'amber', 'spans_all_days' => false, 'sort_order' => 45],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'tongkhaiphort@gmail.com')->first()
            ?? User::query()->firstOrFail();

        foreach (self::defaultEntries() as $entry) {
            Schedule::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'title' => $entry['title'],
                    'day_of_week' => $entry['day_of_week'],
                    'start_time' => $entry['start_time'],
                    'schedule_group' => $entry['schedule_group'],
                ],
                array_merge($entry, ['is_active' => true])
            );
        }
    }
}
