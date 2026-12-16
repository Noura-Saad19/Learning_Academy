<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Seeder;

/**
 * The lessons the seeded courses start with.
 *
 * A course page with no lessons says so in as many words, and a student who
 * opens a course finds an empty list, which is not what a demo should show.
 * This gives every seeded course a short curriculum in its own subject: five
 * text lessons, in order, the first one marked preview so the public course
 * page can show the titles before anyone signs in.
 *
 * The lessons are text lessons on purpose. A video or a file lesson would mean
 * a path on the private disk, and a seeder cannot invent the bytes behind it;
 * a text lesson carries its content in the row and is complete the moment it
 * is written.
 *
 * A course that already has a lesson is left alone, so a trainer who has
 * written their own curriculum keeps it when the demo is reset.
 */
class LessonSeeder extends Seeder
{
    /**
     * How many lessons each seeded course gets.
     */
    public const LESSONS_PER_COURSE = 5;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $curricula = $this->curricula();

        foreach (Course::with('category')->get() as $course) {
            if ($course->lessons()->exists()) {
                continue;
            }

            $category = $course->category ? $course->category->name : 'Programming';
            $lessons = $curricula[$category] ?? $curricula['Programming'];

            foreach (array_slice($lessons, 0, self::LESSONS_PER_COURSE) as $index => $lesson) {
                Lesson::create([
                    'course_id' => $course->id,
                    'title' => $lesson['title'],
                    'description' => $lesson['description'],
                    'position' => $index + 1,
                    // The first lesson is the taster the public course page
                    // lists by title. The rest are the course proper.
                    'visibility' => $index === 0 ? Lesson::VISIBILITY_PREVIEW : Lesson::VISIBILITY_PUBLISHED,
                    'kind' => Lesson::KIND_TEXT,
                    'body' => $lesson['body'],
                ]);
            }
        }
    }

    /**
     * One short curriculum per seeded category.
     *
     * @return array<string, array<int, array<string, string>>>
     */
    private function curricula()
    {
        return [
            'Programming' => [
                [
                    'title' => 'Setting up your tools',
                    'description' => 'The editor, the runtime and the database client this course uses, installed and working.',
                    'body' => "Install the editor, the runtime and a database client. Run a program that prints a line, then change it and run it again, so you know the edit you make is the one that runs. If something fails here, it fails for a reason worth reading: the message names the file and the line.",
                ],
                [
                    'title' => 'Your first program',
                    'description' => 'A program that reads a value, does something with it and prints the answer.',
                    'body' => "A program is a list of instructions the machine runs in order. Start with one that takes a number, doubles it and prints the result, then give it a name and call it twice. Naming a piece of work is how a program stops being one long list and starts being something you can read.",
                ],
                [
                    'title' => 'Variables, types and what goes wrong',
                    'description' => 'Storing values, the types they carry, and the errors that come from mixing them.',
                    'body' => "A variable is a name for a value, and the type is what the value can do. A number adds; a piece of text joins. Most beginner errors are one type being used as another, and the fix is usually to convert it once, where it enters the program, rather than everywhere it is used.",
                ],
                [
                    'title' => 'Making decisions and repeating work',
                    'description' => 'Conditions, loops, and the off-by-one mistakes that come with them.',
                    'body' => "A condition chooses a path; a loop repeats one. Write a loop that counts from one to ten and prints each number, then change the bound and predict the output before you run it. Predicting the result is the habit that makes the rest of programming easier.",
                ],
                [
                    'title' => 'Putting it together: a small project',
                    'description' => 'A program that keeps a list of records, searches it and prints what it found.',
                    'body' => "Take the pieces from the first four lessons and build something small and whole: a list of records held in memory, a search over it, and a printed result. Keep the parts in separate functions so each one can be tested on its own, and read the whole file once at the end as if someone else had written it.",
                ],
            ],
            'Medical' => [
                [
                    'title' => 'The vocabulary of the body',
                    'description' => 'The terms for position, direction and structure that every later lesson uses.',
                    'body' => "Anatomy is easier once the words for direction are settled: anterior and posterior, proximal and distal, medial and lateral. Learn them against your own hand and arm, where you can point at each one, and the descriptions in the next lessons stop being a list to memorise.",
                ],
                [
                    'title' => 'Reading a patient history',
                    'description' => 'What to ask, in what order, and what the answers change.',
                    'body' => "A history is taken in a fixed order so that nothing is left out when the conversation goes somewhere unexpected: the presenting complaint, its timeline, what makes it better or worse, the background, the medication. Write one out for a case you are given, and mark the two answers that changed what you would do next.",
                ],
                [
                    'title' => 'The examination, step by step',
                    'description' => 'Inspection, palpation, percussion and auscultation, and why the order is fixed.',
                    'body' => "The examination runs in the same order every time because each step can change what the next one finds. Practise the sequence on a healthy volunteer until you no longer think about the order, then the attention goes where it belongs, on what you are finding rather than on what comes next.",
                ],
                [
                    'title' => 'Common findings and what they suggest',
                    'description' => 'The findings that come up most often, and the short list each one raises.',
                    'body' => "A finding is not a diagnosis. Take three common ones and write the short list each raises, then the one question that would narrow it. This is the reasoning the clinical years are built on, and it is a habit rather than a fact to memorise.",
                ],
                [
                    'title' => 'Case study: bringing it together',
                    'description' => 'One case followed from the first complaint to the plan.',
                    'body' => "Read the case through once without notes, then again with the history and examination headings beside you. Write the problem list, the short list for each problem, and the next step you would take. Compare it with the discussion at the end and note where your reasoning and the case's differ.",
                ],
            ],
            'English' => [
                [
                    'title' => 'Talking about now',
                    'description' => 'The present simple and the present continuous, and when each one is right.',
                    'body' => "The present simple is for what is generally true and for habits: I work here, she studies in the evening. The present continuous is for what is happening around now: I am working on a report this week. Write five sentences about your own week in each, then read them aloud, because the difference is easier to hear than to explain.",
                ],
                [
                    'title' => 'Talking about the past',
                    'description' => 'The past simple, the past continuous and the present perfect.',
                    'body' => "The past simple puts an action at a finished time: I called him yesterday. The present perfect connects it to now: I have called him, so he knows. Decide first whether the time is finished, and the tense follows; most of the difficulty in this lesson is really a question about time.",
                ],
                [
                    'title' => 'Plans, promises and predictions',
                    'description' => 'Going to, will, and the difference a listener hears between them.',
                    'body' => "Use going to for a plan you already made and will for a decision made now, at the moment of speaking. Use will for a prediction you believe and might for one you are less sure of. Write three sentences about next month, one of each, and say which one you would actually say to a colleague.",
                ],
                [
                    'title' => 'Everyday vocabulary at work',
                    'description' => 'The words for meetings, email and deadlines, with the phrases they come in.',
                    'body' => "Learn vocabulary in phrases rather than single words: to meet a deadline, to follow up, to bring something forward. Take ten phrases from a real email and write your own sentence with each, then use two of them in a short message to a colleague.",
                ],
                [
                    'title' => 'Speaking practice: a short conversation',
                    'description' => 'A two-minute exchange, prepared and then spoken without notes.',
                    'body' => "Prepare a two-minute answer to a question you are likely to be asked, with three points in order. Say it once with your notes, once without, and once to someone who will ask a follow-up question. The third time is the one that counts, because a conversation is the part you cannot prepare alone.",
                ],
            ],
        ];
    }
}
