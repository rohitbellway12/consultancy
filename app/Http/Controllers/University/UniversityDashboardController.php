<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\UniversityNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class UniversityDashboardController extends Controller
{
    public function index()
    {
        $university = Auth::guard('university')->user();

        $studentsQuery = Student::where('university_id', $university->id)
            ->whereNotNull('agent_id')
            ->where('status', 'completed');

        $totalCompletedStudents = (clone $studentsQuery)->count();

        $hasDegreeColumn = Schema::hasColumn('students', 'degree_program');
        if ($hasDegreeColumn) {
            $bachelorCount = (clone $studentsQuery)->where('degree_program', 'Bachelor')->count();
            $masterCount = (clone $studentsQuery)->where('degree_program', 'Master')->count();
            $phdCount = (clone $studentsQuery)->where('degree_program', 'PhD')->count();
            $degreeProgramCount = $bachelorCount + $masterCount + $phdCount;
            $languageCourseCount = (clone $studentsQuery)->where('degree_program', 'Language Course')->count();
        } else {
            $bachelorCount = 0;
            $masterCount = 0;
            $phdCount = 0;
            $degreeProgramCount = 0;
            $languageCourseCount = 0;
        }

        if (Schema::hasColumn('students', 'after_graduation_status')) {
            $returnCountryCount = (clone $studentsQuery)->where('after_graduation_status', 'Return Country')->count();
            $workingCount = (clone $studentsQuery)->where('after_graduation_status', 'Working')->count();
            $jobSearchingCount = (clone $studentsQuery)->where('after_graduation_status', 'Job Searching')->count();
            $afterGraduationTotal = $returnCountryCount + $workingCount + $jobSearchingCount;
        } else {
            $returnCountryCount = 0;
            $workingCount = 0;
            $jobSearchingCount = 0;
            $afterGraduationTotal = 0;
        }

        $hasEnglishCol = Schema::hasColumn('students', 'english_language_level');

        $countEnglishCert = function (string $cert) use ($studentsQuery, $hasEnglishCol): int {
            $q = clone $studentsQuery;
            if ($hasEnglishCol) {
                return $q->where(function ($sub) use ($cert) {
                    $sub->where('english_language_level', $cert)
                        ->orWhere('korean_language_level', $cert);
                })->count();
            }
            return $q->where('korean_language_level', $cert)->count();
        };

        $certCounts = [
            'IELTS' => $countEnglishCert('IELTS'),
            'CEFR'  => $countEnglishCert('CEFR'),
            'TOEFL' => $countEnglishCert('TOEFL'),
            'TOPIK' => (clone $studentsQuery)->where('korean_language_level', 'like', 'TOPIK%')->count(),
            'KIIP'  => (clone $studentsQuery)->where('korean_language_level', 'like', 'KIIP%')->count(),
        ];

        $koreanProficiencyCount = (clone $studentsQuery)
            ->where(function ($q) use ($hasEnglishCol) {
                $q->where(function ($k) {
                    $k->whereNotNull('korean_language_level')
                      ->where('korean_language_level', '!=', '');
                });
                if ($hasEnglishCol) {
                    $q->orWhere(function ($e) {
                        $e->whereNotNull('english_language_level')
                          ->where('english_language_level', '!=', '');
                    });
                }
            })
            ->count();

        $nationalityBreakdown = (clone $studentsQuery)
            ->selectRaw("COALESCE(NULLIF(nationality, ''), 'International') as country_label, COUNT(*) as total")
            ->groupBy('country_label')
            ->orderByDesc('total')
            ->take(4)
            ->pluck('total', 'country_label');

        $allNotifications = UniversityNotification::forUniversity($university->id)->latest()->take(20)->get();
        $latestUnreadNotification = $allNotifications->first(fn ($n) => ! $n->isReadBy($university->id));
        $unreadNotificationCount = UniversityNotification::unreadCountFor($university->id);

        $recentStudents = (clone $studentsQuery)
            ->latest()
            ->take(10)
            ->get();

        return view('pages.university.dashboard', compact(
            'university',
            'totalCompletedStudents',
            'koreanProficiencyCount',
            'bachelorCount',
            'masterCount',
            'phdCount',
            'degreeProgramCount',
            'languageCourseCount',
            'returnCountryCount',
            'workingCount',
            'jobSearchingCount',
            'afterGraduationTotal',
            'certCounts',
            'nationalityBreakdown',
            'latestUnreadNotification',
            'unreadNotificationCount',
            'recentStudents'
        ));
    }
}
