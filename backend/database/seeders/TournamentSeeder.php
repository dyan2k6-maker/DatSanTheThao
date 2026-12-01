<?php

namespace Database\Seeders;

use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TournamentStanding;
use App\Models\TournamentTeam;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TournamentSeeder extends Seeder
{
    public function run(): void
    {
        $ownerMinh = User::where('email', 'chusan.minh@datsan.vn')->firstOrFail();
        $ownerPhong = User::where('email', 'chusan.phong@datsan.vn')->firstOrFail();
        $ownerTung = User::where('email', 'chusan.tung@datsan.vn')->firstOrFail();
        $users = User::where('role', 'user')->where('status', 'active')->get();

        $tournamentsData = [
            [
                'owner_id' => $ownerMinh->id,
                'name' => 'Giải Bóng Đá 7 Người Chảo Lửa Cup 2026',
                'sport' => 'football',
                'cover' => 'https://images.unsplash.com/photo-1529900748604-07564a03e7a6?w=800',
                'prize' => '15.000.000đ + Cúp Vô Địch',
                'fee' => 500000,
                'max_teams' => 16,
                'register_from' => Carbon::now()->subDays(10)->toDateString(),
                'register_to' => Carbon::now()->addDays(10)->toDateString(),
                'rules' => 'Thi đấu luật bóng đá 7 người. Mỗi đội tối đa 14 cầu thủ.',
                'status' => 'open',
                'approved_at' => Carbon::now()->subDays(11),
            ],
            [
                'owner_id' => $ownerPhong->id,
                'name' => 'Giải Tennis Sao Vàng Open Mở Rộng',
                'sport' => 'tennis',
                'cover' => 'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=800',
                'prize' => '10.000.000đ',
                'fee' => 400000,
                'max_teams' => 16,
                'register_from' => Carbon::now()->subDays(20)->toDateString(),
                'register_to' => Carbon::now()->subDays(2)->toDateString(),
                'rules' => 'Nội dung đôi nam phong trào.',
                'status' => 'ongoing',
                'approved_at' => Carbon::now()->subDays(21),
            ],
            [
                'owner_id' => $ownerMinh->id,
                'name' => 'Giải Pickleball Đôi Nam Nữ Tranh Cúp Tân Bình 2026',
                'sport' => 'pickleball',
                'cover' => 'https://images.unsplash.com/photo-1622279457486-62dcc4a431d6?w=800',
                'prize' => '8.000.000đ + Huy Chương Vàng',
                'fee' => 300000,
                'max_teams' => 16,
                'register_from' => Carbon::today()->toDateString(),
                'register_to' => Carbon::now()->addDays(18)->toDateString(),
                'rules' => 'Thi đấu theo luật Pickleball quốc tế USAPA.',
                'status' => 'pending',
                'approved_at' => null,
            ],
            [
                'owner_id' => $ownerTung->id,
                'name' => 'Giải Cầu Lông Arena Cầu Giấy Mùa Thu',
                'sport' => 'badminton',
                'cover' => 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=800',
                'prize' => '12.000.000đ + Quà Tài Trợ',
                'fee' => 350000,
                'max_teams' => 12,
                'register_from' => Carbon::now()->subDays(45)->toDateString(),
                'register_to' => Carbon::now()->subDays(30)->toDateString(),
                'rules' => 'Đôi nam nữ phong trào 21 điểm 3 set.',
                'status' => 'completed',
                'approved_at' => Carbon::now()->subDays(46),
            ],
        ];

        $teamNames = ['FC Bách Khoa', 'FC IT Devs', 'CLB Sao Mai', 'Đội Sức Trẻ', 'Phoenix United', 'Tân Bình Stars'];

        foreach ($tournamentsData as $tIdx => $tData) {
            $tournament = Tournament::create($tData);
            $teams = [];

            foreach ($teamNames as $idx => $tName) {
                $user = $users[$idx % $users->count()] ?? null;
                $team = TournamentTeam::create([
                    'tournament_id' => $tournament->id,
                    'user_id' => $user?->id,
                    'name' => $tName . ($tIdx > 0 ? " #{$tIdx}" : ''),
                    'captain' => $user?->full_name ?? "Đội trưởng {$idx}",
                    'phone' => $user?->phone ?? "09810000{$idx}",
                    'status' => ($idx === 5 && $tData['status'] === 'open') ? 'pending' : 'approved',
                ]);
                $teams[] = $team;

                // Standings for approved teams
                if ($team->status === 'approved') {
                    $won = $tData['status'] === 'completed' ? rand(2, 4) : ($tData['status'] === 'ongoing' ? rand(0, 2) : 0);
                    $drawn = $tData['status'] === 'completed' ? rand(0, 1) : 0;
                    $lost = $tData['status'] === 'completed' ? (4 - $won - $drawn) : 0;
                    $played = $won + $drawn + $lost;

                    TournamentStanding::create([
                        'tournament_id' => $tournament->id,
                        'team_id' => $team->id,
                        'team_name' => $team->name,
                        'played' => $played,
                        'won' => $won,
                        'drawn' => $drawn,
                        'lost' => max(0, $lost),
                        'points' => ($won * 3) + $drawn,
                    ]);
                }
            }

            // Create sample matches for open/ongoing/completed tournaments
            if (count($teams) >= 4) {
                TournamentMatch::create([
                    'tournament_id' => $tournament->id,
                    'round' => 'Vòng 1',
                    'home_team_id' => $teams[0]->id,
                    'away_team_id' => $teams[1]->id,
                    'home_score' => $tData['status'] === 'open' ? null : 3,
                    'away_score' => $tData['status'] === 'open' ? null : 1,
                    'match_time' => Carbon::now()->addDays($tData['status'] === 'open' ? 5 : -3)->setTime(18, 0),
                    'status' => $tData['status'] === 'open' ? 'scheduled' : 'finished',
                ]);

                TournamentMatch::create([
                    'tournament_id' => $tournament->id,
                    'round' => 'Vòng 1',
                    'home_team_id' => $teams[2]->id,
                    'away_team_id' => $teams[3]->id,
                    'home_score' => $tData['status'] === 'completed' ? 2 : null,
                    'away_score' => $tData['status'] === 'completed' ? 2 : null,
                    'match_time' => Carbon::now()->addDays($tData['status'] === 'completed' ? -2 : 6)->setTime(19, 30),
                    'status' => $tData['status'] === 'completed' ? 'finished' : 'scheduled',
                ]);
            }
        }
    }
}

