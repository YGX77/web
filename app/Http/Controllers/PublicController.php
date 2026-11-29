<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\Event;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Post;
use App\Models\Testimonial;
use App\Services\AccessService;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PublicController extends Controller
{
    public function home()
    {
        $popular = Course::published()->withCardStats()->with(['category', 'instructor'])->orderByDesc('is_featured')->orderByDesc('enrollments_count')->latest('published_at')->take(8)->get();
        $lead = $popular->first();

        return view('public.home', [
            'popular' => $popular,
            'spotlight' => $lead?->load(['levels.modules.lessons']),
            'programs' => Course::published()->withCardStats()->with(['category', 'instructor'])->where('type', 'program')->latest('published_at')->take(4)->get(),
            'instructor' => \App\Models\User::whereHas('teachingCourses', fn ($q) => $q->published())->withCount(['teachingCourses' => fn ($q) => $q->published()])->orderByDesc('teaching_courses_count')->first(),
            'faqs' => feature('faq') ? \App\Models\Faq::where('is_active', true)->orderBy('position')->take(6)->get() : collect(),
            'lessonsCount' => \App\Models\Lesson::whereHas('course', fn ($q) => $q->published())->count(),
            'certificatesCount' => feature('certificates') ? \App\Models\Certificate::whereNull('revoked_at')->count() : 0,
            'categories' => Category::orderBy('position')->withCount(['courses' => fn ($q) => $q->published()])->take(8)->get(),
            'learnersCount' => \App\Models\Enrollment::distinct('user_id')->count('user_id'),
            'coursesCount' => Course::published()->count(),
            'events' => Event::where('status', 'published')->where('starts_at', '>=', now())->orderBy('starts_at')->take(3)->get(),
            'testimonials' => Testimonial::where('is_approved', true)->where('is_featured', true)->latest()->take(6)->get(),
            'posts' => Post::published()->where('type', 'article')->latest('published_at')->take(3)->get(),
        ]);
    }

    public function about()
    {
        return view('public.about');
    }

    public function founder()
    {
        return view('public.founder', [
            'courses' => Course::published()->withCardStats()->latest()->take(6)->get(),
        ]);
    }

    public function courses(Request $request)
    {
        $courses = Course::published()->withCardStats()->with(['category', 'instructor'])
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', "%$term%")->orWhere('summary', 'like', "%$term%")))
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->category, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->price === 'free', fn ($q) => $q->where('price', 0))
            ->when($request->price === 'paid', fn ($q) => $q->where('price', '>', 0))
            ->when($request->sort, fn ($q, $sort) => match ($sort) {
                'price_asc' => $q->orderBy('price'),
                'price_desc' => $q->orderByDesc('price'),
                'popular' => $q->orderByDesc('enrollments_count'),
                default => $q->latest('published_at'),
            }, fn ($q) => $q->orderByDesc('is_featured')->latest('published_at'))
            ->paginate(12)->withQueryString();

        return view('public.courses', [
            'courses' => $courses,
            'categories' => Category::orderBy('position')->get(),
        ]);
    }

    public function course(Request $request, Course $course, AccessService $access, CheckoutService $checkout)
    {
        $offered = in_array($course->type, app(\App\Support\Features::class)->courseTypes(), true);
        abort_unless(($course->status === 'published' && $offered) || $course->isManagedBy($request->user()), 404);
        $course->load(['levels.modules.lessons', 'instructor', 'category', 'quizzes']);
        $user = $request->user();

        return view('public.course', [
            'course' => $course,
            'hasAccess' => $access->canAccessCourse($user, $course),
            'subscription' => $access->coveringSubscription($user, $course),
            'testimonials' => $course->testimonials()->where('is_approved', true)->latest()->take(6)->get(),
            'packages' => feature('packages') ? $course->packages()->published()->where('type', 'bundle')->get() : collect(),
            'maxInstallments' => $checkout->maxInstallments($course),
            'lessonCount' => $course->lessons()->count(),
            'related' => Course::published()->withCardStats()->where('id', '!=', $course->id)->where('category_id', $course->category_id)->take(3)->get(),
        ]);
    }

    private function packageTypes(): array
    {
        return array_keys(array_filter(['bundle' => feature('packages'), 'subscription' => feature('subscriptions')]));
    }

    public function packages()
    {
        abort_unless($this->packageTypes(), 404);

        return view('public.packages', ['packages' => Package::published()->whereIn('type', $this->packageTypes())->with('courses')->get()]);
    }

    public function package(Package $package, CheckoutService $checkout)
    {
        abort_unless($package->status === 'published' && in_array($package->type, $this->packageTypes(), true), 404);
        $package->load('courses');

        return view('public.package', ['package' => $package, 'maxInstallments' => $checkout->maxInstallments($package)]);
    }

    public function events(Request $request)
    {
        $base = Event::where('status', 'published')->when($request->type, fn ($q, $t) => $q->where('type', $t));

        return view('public.events', [
            'upcoming' => (clone $base)->where('starts_at', '>=', now()->subHours(3))->orderBy('starts_at')->get(),
            'past' => (clone $base)->where('starts_at', '<', now()->subHours(3))->latest('starts_at')->take(12)->get(),
        ]);
    }

    public function event(Request $request, Event $event)
    {
        abort_unless($event->status === 'published', 404);

        return view('public.event', ['event' => $event, 'registered' => $event->isRegistered($request->user())]);
    }

    public function registerEvent(Request $request, Event $event)
    {
        abort_unless($event->status === 'published', 404);
        if (! $event->registration_open || $event->isFull() || ($event->ends_at ?? $event->starts_at)->isPast()) {
            return back()->with('error', 'التسجيل في هذه الفعالية غير متاح.');
        }
        $user = $request->user();
        if ($event->course_id && ! app(AccessService::class)->canAccessCourse($user, $event->course)) {
            return back()->with('error', 'هذه الفعالية خاصة بمتدربي دورة «'.$event->course->title.'».');
        }
        $data = $user
            ? ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone]
            : $request->validate(['name' => 'required|max:255', 'email' => 'required|email', 'phone' => 'nullable|max:30']);

        $event->registrations()->updateOrCreate(['email' => strtolower($data['email'])], $data + ['user_id' => $user?->id, 'status' => 'registered']);

        return back()->with('success', 'تم تسجيلك في الفعالية. ستصلك التفاصيل وروابط الحضور.');
    }

    public function blog(Request $request)
    {
        return $this->postList($request, 'article', 'public.blog');
    }

    public function library(Request $request)
    {
        return $this->postList($request, 'resource', 'public.library');
    }

    private function postList(Request $request, string $type, string $view)
    {
        $posts = Post::published()->where('type', $type)
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', "%$term%"))
            ->when($request->category, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->latest('published_at')->paginate(12)->withQueryString();

        return view($view, ['posts' => $posts, 'categories' => Category::orderBy('position')->get()]);
    }

    public function post(Request $request, Post $post)
    {
        abort_unless($post->status === 'published' && feature($post->type === 'resource' ? 'library' : 'blog'), 404);
        $post->increment('views');
        $locked = $post->members_only && ! $request->user();

        return view('public.post', [
            'post' => $post,
            'locked' => $locked,
            'related' => Post::published()->where('type', $post->type)->whereKeyNot($post->id)->latest()->take(3)->get(),
        ]);
    }

    public function downloadResource(Request $request, Post $post)
    {
        abort_unless($post->status === 'published' && $post->file_path, 404);
        if ($post->members_only && ! $request->user()) {
            return redirect()->guest(route('login'));
        }

        return Storage::disk('local')->download($post->file_path);
    }

    public function testimonials()
    {
        return view('public.testimonials', [
            'testimonials' => Testimonial::where('is_approved', true)->with('course')->latest()->paginate(18),
            'myCourses' => auth()->user()?->courses()->get() ?? collect(),
        ]);
    }

    public function storeTestimonial(Request $request)
    {
        $data = $request->validate([
            'course_id' => 'nullable|exists:courses,id',
            'rating' => 'required|integer|between:1,5',
            'title' => 'nullable|max:255',
            'body' => 'required|min:10|max:2000',
        ]);
        Testimonial::create($data + ['user_id' => $request->user()->id, 'name' => $request->user()->name, 'is_approved' => false]);

        return back()->with('success', 'شكراً لمشاركتك! سيظهر رأيك بعد مراجعته.');
    }

    public function verifyCertificate(Request $request)
    {
        $code = trim((string) $request->query('code'));
        $certificate = $code ? Certificate::where('code', strtoupper($code))->first() : null;

        return view('public.verify', ['code' => $code, 'certificate' => $certificate]);
    }

    public function certificate(string $code)
    {
        $certificate = Certificate::where('code', strtoupper($code))->with('course')->firstOrFail();

        return view('public.certificate', compact('certificate'));
    }

    public function faq()
    {
        return view('public.faq', ['groups' => Faq::where('is_active', true)->orderBy('position')->get()->groupBy('group')]);
    }

    public function contact()
    {
        return view('public.contact');
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|max:30',
            'subject' => 'nullable|max:255',
            'message' => 'required|max:5000',
            'website' => 'prohibited', // honeypot
        ]);
        ContactMessage::create($data);

        return back()->with('success', 'تم استلام رسالتك، سنتواصل معك قريباً.');
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'website' => 'prohibited']);
        \App\Models\Subscriber::updateOrCreate(
            ['email' => strtolower($data['email'])],
            ['is_active' => true, 'user_id' => $request->user()?->id]
        );

        return back()->with('success', 'تم اشتراكك في النشرة البريدية. شكراً لك!');
    }

    public function sitemap()
    {
        $pages = ['home' => null, 'about' => 'about', 'founder' => 'founder', 'courses.index' => null,
            'packages.index' => $this->packageTypes() ? null : 'packages', 'events.index' => 'events', 'blog.index' => 'blog',
            'library.index' => 'library', 'testimonials.index' => 'testimonials', 'faq' => 'faq', 'contact' => 'contact',
            'certificates.verify' => 'certificate_verify'];
        $urls = collect($pages)->filter(fn ($f) => $f === null || ($f !== 'packages' && feature($f)))
            ->keys()->map(fn ($r) => ['loc' => route($r), 'lastmod' => null]);

        $urls = $urls->merge(Course::published()->get()->map(fn ($c) => ['loc' => route('courses.show', $c), 'lastmod' => $c->updated_at]))
            ->merge(Package::published()->whereIn('type', $this->packageTypes())->get()->map(fn ($p) => ['loc' => route('packages.show', $p), 'lastmod' => $p->updated_at]));
        if (feature('events')) {
            $urls = $urls->merge(Event::where('status', 'published')->get()->map(fn ($e) => ['loc' => route('events.show', $e), 'lastmod' => $e->updated_at]));
        }
        $postTypes = array_keys(array_filter(['article' => feature('blog'), 'resource' => feature('library')]));
        $urls = $urls->merge(Post::published()->whereIn('type', $postTypes)->get()->map(fn ($p) => ['loc' => route('blog.show', $p), 'lastmod' => $p->updated_at]));

        return response()->view('public.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /my\nDisallow: /learn\nDisallow: /checkout\n".(feature('sitemap') ? "\nSitemap: ".route('sitemap')."\n" : '');

        return response($body)->header('Content-Type', 'text/plain');
    }
}
