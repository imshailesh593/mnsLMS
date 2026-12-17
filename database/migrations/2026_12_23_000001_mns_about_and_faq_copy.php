<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the stock About Us text and FAQ with MNS Institute copy.
 * Only overwrites content that is still the original placeholder, so edits made in the admin panel are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('frontend_settings')) {
            return;
        }

        $about = DB::table('frontend_settings')->where('key', 'about_us')->value('value');
        if ($about === null || str_contains($about, 'Limitless learning') || trim(strip_tags((string) $about)) === '') {
            $this->put('about_us', self::about());
        }

        $faqs = DB::table('frontend_settings')->where('key', 'website_faqs')->value('value');
        if ($faqs === null || str_contains($faqs, 'procrastinate')) {
            $this->put('website_faqs', json_encode(self::faqs(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    }

    public function down(): void
    {
    }

    private function put(string $key, string $value): void
    {
        $exists = DB::table('frontend_settings')->where('key', $key)->exists();
        $exists
            ? DB::table('frontend_settings')->where('key', $key)->update(['value' => $value])
            : DB::table('frontend_settings')->insert(['key' => $key, 'value' => $value]);
    }

    private static function about(): string
    {
        return <<<'HTML'
<h2>Build your career. Go global.</h2>
<p>MNS Institute helps people turn their qualifications and skills into a career anywhere in the world. For many of our students, the first step is proving their English: IELTS, OET or PTE. This learning platform is where you prepare for those exams, with realistic practice, honest feedback and teachers who know what the examiners look for.</p>

<h3>What you can do here</h3>
<ul>
<li><strong>Take full mock tests.</strong> Timed, exam-style tests for IELTS, OET and PTE, covering Listening, Reading, Writing and Speaking. The clock runs on our server, just as it does on exam day.</li>
<li><strong>Get real feedback.</strong> Reading and Listening are scored instantly. Writing and Speaking are marked by examiners against the official criteria, with comments on each criterion so you know exactly what to improve.</li>
<li><strong>Learn from expert-led courses.</strong> Structured video lessons, quizzes and resources you can follow at your own pace.</li>
<li><strong>Work with a tutor.</strong> Book a one-to-one session when you want personal guidance, or join a bootcamp for focused, live preparation.</li>
<li><strong>Track your progress.</strong> See your band score for every skill and overall, and compare attempts over time.</li>
</ul>

<h3>How we think about preparation</h3>
<p>Good preparation is specific. We would rather show you one clear thing to fix than hand you a long list of general advice. Every mock test follows the format and timing of the real exam, and every piece of feedback is tied to a marking criterion, so your practice time goes where it matters.</p>
<p>Band scores shown on this platform are indicative. They are based on conversion tables set by the institute and are meant to guide your preparation. They are not official exam results.</p>

<h3>Beyond the exam</h3>
<p>MNS Institute also supports students with their wider goals, from choosing the right pathway to preparing applications for roles in India and abroad. If you would like to talk about your plans, <a href="/contact-us">get in touch</a> and we will be happy to help.</p>

<p><strong>Ready to start?</strong> <a href="/register">Create a free account</a> and take your first mock test today.</p>
HTML;
    }

    private static function faqs(): array
    {
        return [
            ['question' => 'What is MNS Institute?', 'answer' => 'MNS Institute helps students build careers in India and abroad. This platform is our learning space, where you can prepare for the IELTS, OET and PTE exams with mock tests, courses and tutors.'],
            ['question' => 'Which exams can I prepare for here?', 'answer' => 'IELTS, OET and PTE. Each follows the real exam format, with tests for Listening, Reading, Writing and Speaking.'],
            ['question' => 'Do I need an account to take a mock test?', 'answer' => 'Yes. Create a free account so we can save your answers, time your attempt and keep your scores and feedback in one place.'],
            ['question' => 'Are the mock tests free?', 'answer' => 'Some tests are free. Others can be bought individually or as part of a test series. The price, or the word Free, is shown on every test before you start.'],
            ['question' => 'How are my answers marked?', 'answer' => 'Reading and Listening are marked automatically and you see your score as soon as you submit. Writing and Speaking are marked by examiners against the official criteria, and you can see the status of each task on your results page.'],
            ['question' => 'Is the band score the same as my official exam result?', 'answer' => 'No. Band scores here are indicative and based on conversion tables set by the institute. They are designed to guide your preparation, and your official result comes only from the exam provider.'],
            ['question' => 'Can I ask for my Writing or Speaking to be marked again?', 'answer' => 'Yes. If you disagree with a mark, you can request one re-mark for each task from your results page.'],
            ['question' => 'What do I need to take a test?', 'answer' => 'A laptop, tablet or phone with a current browser and a stable internet connection. For Speaking tests you also need a working microphone, and your browser will ask for permission to use it. Headphones are recommended for Listening.'],
            ['question' => 'Can I pause a test?', 'answer' => 'In exam mode the timer runs continuously, just like the real exam, and your answers are saved automatically as you go. If your connection drops, reopen the test and you will continue from your saved answers while time remains.'],
            ['question' => 'How do I pay, and when do I get access?', 'answer' => 'You pay securely online at checkout. As soon as the payment is confirmed, your course or test series is unlocked in your account. If something does not unlock, contact us with your payment details and we will sort it out.'],
            ['question' => 'How long do I keep access to a course or test series?', 'answer' => 'The access period is shown on the course or series page before you buy. Some are lifetime and some are limited-time, and a series shows its valid-until date once you own it.'],
            ['question' => 'Do courses include a certificate?', 'answer' => 'Courses marked as certificate courses give you a certificate when you complete them. Check the course page to see whether a course includes one.'],
            ['question' => 'How do I book a tutor?', 'answer' => 'Open Find A Tutor from the menu, choose a tutor and pick a free slot. You will see their fee before you confirm.'],
            ['question' => 'I forgot my password. What should I do?', 'answer' => 'On the login page choose Forget Password, enter your email address and we will send you a link to set a new one. Check your spam folder if it does not arrive within a few minutes.'],
            ['question' => 'How can I contact you?', 'answer' => 'Use the Contact page to send us a message, or raise a support ticket from your account if you are already a student. We will get back to you as soon as we can.'],
        ];
    }
};
