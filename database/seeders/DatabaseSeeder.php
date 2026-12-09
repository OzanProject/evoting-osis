<?php

namespace Database\Seeders;

use App\Enums\ElectionStatus;
use App\Enums\SchoolLevel;
use App\Enums\UserRole;
use App\Models\Candidate;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@evoting.sch.id'],
            [
                'name' => 'Admin Pembina OSIS',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'panitia@evoting.sch.id'],
            [
                'name' => 'Panitia Bilik Suara',
                'password' => Hash::make('password'),
                'role' => UserRole::Panitia,
                'email_verified_at' => now(),
            ],
        );

        SchoolSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'name' => 'SMP Negeri 1 Nusantara',
                'level' => SchoolLevel::Smp->value,
                'address' => 'Jl. Pendidikan No. 10, Kec. Merdeka, Kota Nusantara',
                'principal_name' => 'Drs. H. Ahmad Fauzi, M.Pd.',
                'principal_nip' => '197004121995121001',
                'advisor_name' => 'Siti Rahmawati, S.Pd.',
                'advisor_nip' => '198608152010012014',
                'committee_chair_name' => 'Raka Pratama Putra',
            ],
        );

        $classroomNames = [
            ['name' => '7A', 'grade_level' => 7],
            ['name' => '7B', 'grade_level' => 7],
            ['name' => '8A', 'grade_level' => 8],
            ['name' => '8B', 'grade_level' => 8],
            ['name' => '9A', 'grade_level' => 9],
            ['name' => '9B', 'grade_level' => 9],
        ];

        $classrooms = [];
        foreach ($classroomNames as $data) {
            $classrooms[$data['name']] = Classroom::query()->firstOrCreate(
                ['name' => $data['name']],
                ['grade_level' => $data['grade_level']],
            );
        }

        $election = Election::query()->firstOrCreate(
            ['title' => 'Pemilihan Ketua & Wakil Ketua OSIS 2026/2027'],
            [
                'start_at' => now()->startOfDay()->addHours(7),
                'end_at' => now()->startOfDay()->addHours(15),
                'status' => ElectionStatus::Active,
                'committee_chair_name' => 'Raka Pratama Putra',
            ],
        );

        $candidatesData = [
            [
                'number' => 1,
                'chairman_name' => 'Nadia Kusuma Putri',
                'vice_name' => 'Dimas Aditya Saputra',
                'vision' => 'Mewujudkan OSIS yang kreatif, inklusif, dan berprestasi dengan semangat kolaborasi seluruh siswa.',
                'mission' => "1. Menghidupkan kembali kegiatan literasi digital dan klub sains sekolah.\n2. Membuka kotak aspirasi siswa secara transparan setiap bulan.\n3. Menyelenggarakan pekan kreativitas seni dan olahraga antar kelas.",
            ],
            [
                'number' => 2,
                'chairman_name' => 'Farhan Maulana Hakim',
                'vice_name' => 'Aulia Zahra Maharani',
                'vision' => 'Membangun generasi SMP yang berakhlak mulia, disiplin, peduli lingkungan, dan siap menghadapi era digital.',
                'mission' => "1. Menggerakkan program Sekolah Hijau bebas plastik sekali pakai.\n2. Meningkatkan kedisiplinan dan budaya 5S (Senyum, Salam, Sapa, Sopan, Santun).\n3. Mendukung penuh prestasi ekstrakurikuler akademik maupun non-akademik.",
            ],
            [
                'number' => 3,
                'chairman_name' => 'Bima Sakti Nugroho',
                'vice_name' => 'Keisha Anandita Sari',
                'vision' => 'Menjadikan OSIS sebagai wadah aspirasi yang ramah, inovatif, dan mempersatukan seluruh warga sekolah.',
                'mission' => "1. Membuat kalender kegiatan siswa yang terencana dan melibatkan seluruh kelas 7, 8, dan 9.\n2. Mengadakan pelatihan kepemimpinan dasar dan public speaking untuk siswa.\n3. Menguatkan solidaritas melalui aksi sosial dan bakti lingkungan.",
            ],
        ];

        foreach ($candidatesData as $cand) {
            Candidate::query()->firstOrCreate(
                [
                    'election_id' => $election->id,
                    'number' => $cand['number'],
                ],
                $cand,
            );
        }

        $sampleVoters = [
            ['nisn' => '0091000001', 'name' => 'Aditya Pratama', 'gender' => 'L', 'class' => '7A', 'token' => 'A7B2K9'],
            ['nisn' => '0091000002', 'name' => 'Bunga Citra Lestari', 'gender' => 'P', 'class' => '7A', 'token' => 'C4D8M3'],
            ['nisn' => '0091000003', 'name' => 'Cahya Ramadhan', 'gender' => 'L', 'class' => '7B', 'token' => 'E5F9P2'],
            ['nisn' => '0091000004', 'name' => 'Dinda Aulia Rahma', 'gender' => 'P', 'class' => '8A', 'token' => 'G6H3Q7'],
            ['nisn' => '0091000005', 'name' => 'Eko Prasetyo', 'gender' => 'L', 'class' => '8B', 'token' => 'J8K4R5'],
            ['nisn' => '0091000006', 'name' => 'Fajar Kurniawan', 'gender' => 'L', 'class' => '9A', 'token' => 'M2N6S9'],
            ['nisn' => '0091000007', 'name' => 'Gita Permata Sari', 'gender' => 'P', 'class' => '9B', 'token' => 'T3V7W4'],
        ];

        foreach ($sampleVoters as $voterData) {
            Voter::query()->firstOrCreate(
                [
                    'election_id' => $election->id,
                    'nisn' => $voterData['nisn'],
                ],
                [
                    'classroom_id' => $classrooms[$voterData['class']]->id,
                    'name' => $voterData['name'],
                    'gender' => $voterData['gender'],
                    'token' => $voterData['token'],
                    'has_voted' => false,
                ],
            );
        }
    }
}
