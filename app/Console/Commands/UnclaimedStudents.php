<?php

namespace App\Console\Commands;

use App\Models\Student;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * The student rows the old enrolment form left behind.
 *
 * That form created a student from a name and an address typed by anyone, and
 * the row it made never got a password: nobody can sign in to it. What it can
 * hold is a request for a place, an approval, a review, and a removal the
 * academy recorded - all of it real history that no account can reach. The form
 * is gone, but those rows are still there.
 *
 * This command lists them and says what each one holds. It changes nothing, and
 * it has no --remove: deciding what happens to a request somebody made, a review
 * they wrote, or a course they were approved for is the academy's decision, not
 * a cleanup step. The rows are also the only record that the person ever asked.
 */
class UnclaimedStudents extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'academy:unclaimed-students
                            {--limit=100 : How many rows to list}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List the students an enrolment form created that never got a password, and what each one holds';

    public function handle()
    {
        $students = Student::whereNull('password')
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get(['id', 'name', 'email', 'created_at']);

        if ($students->isEmpty()) {
            $this->info('No student row without a password. Nothing to report.');

            return 0;
        }

        $ids = $students->pluck('id')->all();

        $requests = DB::table('course_student')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->whereIn('course_student.student_id', $ids)
            ->orderBy('course_student.id')
            ->get(['course_student.student_id', 'courses.name', 'course_student.status'])
            ->groupBy('student_id');

        $reviews = DB::table('reviews')
            ->whereIn('student_id', $ids)
            ->selectRaw('student_id, count(*) as total')
            ->groupBy('student_id')
            ->pluck('total', 'student_id');

        $removals = DB::table('enrollment_removals')
            ->whereIn('student_id', $ids)
            ->selectRaw('student_id, count(*) as total')
            ->groupBy('student_id')
            ->pluck('total', 'student_id');

        $rows = [];

        foreach ($students as $student) {
            $held = $requests->get($student->id, collect());

            $rows[] = [
                (string) $student->id,
                (string) $student->name,
                (string) $student->email,
                $student->created_at === null ? '' : $student->created_at->format('Y-m-d'),
                $held->isEmpty()
                    ? 'none'
                    : $held->map(fn ($row) => $row->name.' ('.$row->status.')')->implode(', '),
                (string) (int) ($reviews[$student->id] ?? 0),
                (string) (int) ($removals[$student->id] ?? 0),
            ];
        }

        $this->table(['id', 'name', 'email', 'created', 'requests', 'reviews', 'removals'], $rows);

        $holding = $students->filter(function ($student) use ($requests) {
            return $requests->get($student->id, collect())->isNotEmpty();
        })->count();

        $this->newLine();
        $this->line($students->count().' student row(s) without a password; '.$holding.' of them hold at least one request.');
        $this->line('Nobody can sign in to these rows. Nothing was changed.');

        return 0;
    }
}
