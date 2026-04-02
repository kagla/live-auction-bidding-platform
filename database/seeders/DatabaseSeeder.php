<?php

namespace Database\Seeders;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\AuctionQuestion;
use App\Models\AuctionViewer;
use App\Models\AutoBid;
use App\Models\Bid;
use App\Models\Inquiry;
use App\Models\InquiryMessage;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            CategorySeeder::class,
        ]);

        $this->seedUsers();
        $this->seedAuctions();
        $this->seedBids();
        $this->seedAutoBids();
        $this->seedAuctionQuestions();
        $this->seedInquiries();
        $this->seedPayments();
        $this->seedAuctionViewers();
    }

    private function seedUsers(): void
    {
        $koreanUsers = [
            ['name' => '김민수', 'email' => 'minsu.kim@example.com'],
            ['name' => '이지영', 'email' => 'jiyoung.lee@example.com'],
            ['name' => '박준혁', 'email' => 'junhyuk.park@example.com'],
            ['name' => '정수진', 'email' => 'sujin.jung@example.com'],
            ['name' => '최동현', 'email' => 'donghyun.choi@example.com'],
            ['name' => '한예린', 'email' => 'yerin.han@example.com'],
            ['name' => '송민호', 'email' => 'minho.song@example.com'],
            ['name' => '윤서연', 'email' => 'seoyeon.yoon@example.com'],
            ['name' => '임재현', 'email' => 'jaehyun.lim@example.com'],
            ['name' => '오하늘', 'email' => 'haneul.oh@example.com'],
        ];

        foreach ($koreanUsers as $userData) {
            User::factory()->create([
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password' => Hash::make('password'),
                'role' => 'user',
            ]);
        }
    }

    private function seedAuctions(): void
    {
        // user IDs 2-11 are the regular users (admin is 1)
        $userIds = range(2, 11);

        // --- Active auctions (5+) ---
        $activeAuctions = [
            [
                'user_id' => $userIds[0],
                'category_id' => 1, // 전자제품
                'title' => '삼성 갤럭시 S25 울트라 256GB 미개봉',
                'description' => '삼성 갤럭시 S25 울트라 256GB 티타늄 블랙 색상입니다. 완전 미개봉 제품이며 영수증 포함되어 있습니다. 개통 이력 없는 자급제 모델입니다.',
                'starting_price' => 800000,
                'current_price' => 800000,
                'buy_now_price' => 1200000,
                'bid_increment' => 10000,
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(5),
                'status' => 'active',
            ],
            [
                'user_id' => $userIds[1],
                'category_id' => 1, // 전자제품
                'title' => '애플 맥북 프로 14인치 M3 Pro 중고',
                'description' => '2024년 11월 구매한 맥북 프로 14인치 M3 Pro 모델입니다. 18GB 메모리, 512GB SSD 사양이며, 배터리 사이클 수 45회로 상태 매우 양호합니다. 충전기, 박스 모두 포함.',
                'starting_price' => 1500000,
                'current_price' => 1500000,
                'buy_now_price' => 2200000,
                'bid_increment' => 50000,
                'starts_at' => now()->subDays(1),
                'ends_at' => now()->addDays(7),
                'status' => 'active',
            ],
            [
                'user_id' => $userIds[2],
                'category_id' => 2, // 패션
                'title' => '나이키 에어맥스 95 한정판 270mm',
                'description' => '나이키 에어맥스 95 네온 그린 한정판입니다. 사이즈 270mm, 2회 착용으로 상태 거의 새 것과 동일합니다. 정품 박스 및 영수증 포함.',
                'starting_price' => 150000,
                'current_price' => 150000,
                'buy_now_price' => null,
                'bid_increment' => 5000,
                'starts_at' => now()->subDays(3),
                'ends_at' => now()->addDays(4),
                'status' => 'active',
            ],
            [
                'user_id' => $userIds[3],
                'category_id' => 3, // 가구/인테리어
                'title' => '허먼밀러 에어론 의자 풀옵션',
                'description' => '허먼밀러 에어론 리마스터드 사이즈 B 풀옵션 모델입니다. 정품 12년 보증 남아있으며, 사용 기간 약 1년입니다. 직거래 선호하며 배송도 가능합니다.',
                'starting_price' => 700000,
                'current_price' => 700000,
                'buy_now_price' => 1100000,
                'bid_increment' => 20000,
                'starts_at' => now()->subHours(12),
                'ends_at' => now()->addDays(6),
                'status' => 'active',
            ],
            [
                'user_id' => $userIds[4],
                'category_id' => 4, // 스포츠/레저
                'title' => '캘러웨이 패러독스 드라이버 10.5도',
                'description' => '캘러웨이 패러독스 드라이버 10.5도입니다. 벤투스 TR 블루 6S 샤프트 장착, 그립 상태 양호합니다. 헤드커버 포함이며 약 6개월 사용했습니다.',
                'starting_price' => 200000,
                'current_price' => 200000,
                'buy_now_price' => 350000,
                'bid_increment' => 10000,
                'starts_at' => now()->subDays(1),
                'ends_at' => now()->addDays(3),
                'status' => 'active',
            ],
            [
                'user_id' => $userIds[5],
                'category_id' => 5, // 도서/음반
                'title' => 'BTS 앨범 콜렉션 풀세트 (포카 포함)',
                'description' => 'BTS 정규 앨범 1집부터 최신 앨범까지 풀세트입니다. 모든 앨범에 포토카드 포함되어 있으며, 앨범 상태 모두 A급입니다. 개별 판매 불가합니다.',
                'starting_price' => 500000,
                'current_price' => 500000,
                'buy_now_price' => null,
                'bid_increment' => 10000,
                'starts_at' => now()->subHours(6),
                'ends_at' => now()->addDays(10),
                'status' => 'active',
            ],
        ];

        // --- Pending auctions (3+) ---
        $pendingAuctions = [
            [
                'user_id' => $userIds[6],
                'category_id' => 1, // 전자제품
                'title' => '소니 WH-1000XM5 노이즈캔슬링 헤드폰',
                'description' => '소니 WH-1000XM5 블랙 색상입니다. 미개봉 새 제품이며 정품입니다. 해외 직구 제품으로 국내 AS는 불가합니다.',
                'starting_price' => 250000,
                'current_price' => 250000,
                'buy_now_price' => 350000,
                'bid_increment' => 5000,
                'starts_at' => now()->addDays(1),
                'ends_at' => now()->addDays(8),
                'status' => 'pending',
            ],
            [
                'user_id' => $userIds[7],
                'category_id' => 6, // 기타
                'title' => '다이슨 V15 디텍트 무선청소기',
                'description' => '다이슨 V15 디텍트 컴플리트 모델입니다. 1달 사용한 제품이며 모든 부속품 포함되어 있습니다. 레이저 먼지 감지 기능이 정말 유용합니다.',
                'starting_price' => 500000,
                'current_price' => 500000,
                'buy_now_price' => null,
                'bid_increment' => 10000,
                'starts_at' => now()->addDays(2),
                'ends_at' => now()->addDays(9),
                'status' => 'pending',
            ],
            [
                'user_id' => $userIds[8],
                'category_id' => 2, // 패션
                'title' => '구찌 GG 마몬트 숄더백 블랙',
                'description' => '구찌 GG 마몬트 미니 숄더백 블랙 레더입니다. 백화점 정품이며 구매 영수증, 더스트백 포함입니다. 사용감 거의 없는 S급 컨디션입니다.',
                'starting_price' => 1000000,
                'current_price' => 1000000,
                'buy_now_price' => 1500000,
                'bid_increment' => 50000,
                'starts_at' => now()->addDays(3),
                'ends_at' => now()->addDays(10),
                'status' => 'pending',
            ],
        ];

        // --- Ended auctions (5+) ---
        $endedAuctions = [
            [
                'user_id' => $userIds[0],
                'category_id' => 1, // 전자제품
                'title' => '아이패드 프로 12.9인치 6세대 WiFi 256GB',
                'description' => '아이패드 프로 12.9인치 6세대 M2 칩 모델입니다. WiFi 256GB 스페이스 그레이 색상이며, 애플 케어 플러스 2025년 6월까지 남아있습니다.',
                'starting_price' => 600000,
                'current_price' => 600000, // will be updated after bids
                'buy_now_price' => 900000,
                'bid_increment' => 10000,
                'starts_at' => now()->subDays(14),
                'ends_at' => now()->subDays(7),
                'status' => 'ended',
            ],
            [
                'user_id' => $userIds[1],
                'category_id' => 3, // 가구/인테리어
                'title' => '이케아 말름 6칸 서랍장 화이트',
                'description' => '이케아 말름 6칸 서랍장 화이트 색상입니다. 2년 사용했으나 상태 양호합니다. 직거래만 가능하며 분당 정자역 근처에서 거래 희망합니다.',
                'starting_price' => 50000,
                'current_price' => 50000,
                'buy_now_price' => null,
                'bid_increment' => 5000,
                'starts_at' => now()->subDays(10),
                'ends_at' => now()->subDays(3),
                'status' => 'ended',
            ],
            [
                'user_id' => $userIds[2],
                'category_id' => 4, // 스포츠/레저
                'title' => '트렉 에몬다 SL5 로드바이크 54사이즈',
                'description' => '트렉 에몬다 SL5 2024년 모델 54사이즈입니다. 총 주행거리 약 2,000km이며 실내 보관했습니다. 기본 구성품 모두 포함이며 페달은 별도입니다.',
                'starting_price' => 1500000,
                'current_price' => 1500000,
                'buy_now_price' => 2500000,
                'bid_increment' => 50000,
                'starts_at' => now()->subDays(20),
                'ends_at' => now()->subDays(10),
                'status' => 'ended',
            ],
            [
                'user_id' => $userIds[3],
                'category_id' => 5, // 도서/음반
                'title' => '해리포터 원서 전권 하드커버 세트',
                'description' => '해리포터 시리즈 원서 전 7권 하드커버 에디션입니다. 블룸즈버리 영국판이며 상태 모두 양호합니다. 수집용으로 적합합니다.',
                'starting_price' => 80000,
                'current_price' => 80000,
                'buy_now_price' => 150000,
                'bid_increment' => 5000,
                'starts_at' => now()->subDays(12),
                'ends_at' => now()->subDays(5),
                'status' => 'ended',
            ],
            [
                'user_id' => $userIds[4],
                'category_id' => 6, // 기타
                'title' => '레고 스타워즈 밀레니엄 팔콘 75192',
                'description' => '레고 스타워즈 UCS 밀레니엄 팔콘 75192 모델입니다. 미개봉 새 제품이며 박스 상태 완벽합니다. 택배 발송 시 안전 포장 해드립니다.',
                'starting_price' => 700000,
                'current_price' => 700000,
                'buy_now_price' => null,
                'bid_increment' => 20000,
                'starts_at' => now()->subDays(15),
                'ends_at' => now()->subDays(8),
                'status' => 'ended',
            ],
            [
                'user_id' => $userIds[5],
                'category_id' => 2, // 패션
                'title' => '롤렉스 서브마리너 데이트 그린 2023',
                'description' => '롤렉스 서브마리너 데이트 126610LV 그린 베젤 2023년 정품입니다. 풀박스, 보증서 포함이며 백화점 구매 제품입니다.',
                'starting_price' => 3000000,
                'current_price' => 3000000, // no bids on this one
                'buy_now_price' => 5000000,
                'bid_increment' => 100000,
                'starts_at' => now()->subDays(18),
                'ends_at' => now()->subDays(11),
                'status' => 'ended',
                'no_bids' => true, // marker for later
            ],
        ];

        $allAuctions = array_merge($activeAuctions, $pendingAuctions, $endedAuctions);
        $imageCounter = 1;

        foreach ($allAuctions as $auctionData) {
            $noBids = $auctionData['no_bids'] ?? false;
            unset($auctionData['no_bids']);

            $auction = Auction::create($auctionData);

            // Create 1-3 images per auction
            $imageCount = rand(1, 3);
            for ($i = 0; $i < $imageCount; $i++) {
                AuctionImage::create([
                    'auction_id' => $auction->id,
                    'path' => "auctions/sample-{$imageCounter}.jpg",
                    'sort_order' => $i,
                ]);
                $imageCounter++;
            }
        }
    }

    private function seedBids(): void
    {
        $users = User::where('role', 'user')->pluck('id')->toArray();

        // Bids on active auctions
        $activeAuctions = Auction::where('status', 'active')->get();

        foreach ($activeAuctions as $auction) {
            // Exclude the seller from bidders
            $bidders = array_values(array_diff($users, [$auction->user_id]));
            shuffle($bidders);
            $bidderPool = array_slice($bidders, 0, rand(2, 4));

            $currentAmount = (float) $auction->starting_price;
            $bidCount = rand(2, 5);

            for ($i = 0; $i < $bidCount; $i++) {
                $bidderId = $bidderPool[$i % count($bidderPool)];
                $currentAmount += (float) $auction->bid_increment * rand(1, 3);

                $bid = new Bid([
                    'auction_id' => $auction->id,
                    'user_id' => $bidderId,
                    'amount' => $currentAmount,
                    'is_auto_bid' => false,
                ]);
                $bid->created_at = $auction->starts_at->copy()->addHours($i + 1);
                $bid->updated_at = $bid->created_at;
                $bid->save();
            }

            $auction->update([
                'current_price' => $currentAmount,
                'bid_count' => $bidCount,
            ]);
        }

        // Bids on ended auctions (except the no-bids one, which is the last ended auction)
        $endedAuctions = Auction::where('status', 'ended')->get();

        foreach ($endedAuctions as $auction) {
            // Skip the Rolex auction (no bids)
            if (str_contains($auction->title, '롤렉스')) {
                continue;
            }

            $bidders = array_values(array_diff($users, [$auction->user_id]));
            shuffle($bidders);
            $bidderPool = array_slice($bidders, 0, rand(3, 5));

            $currentAmount = (float) $auction->starting_price;
            $bidCount = rand(4, 8);

            $lastBidderId = null;
            for ($i = 0; $i < $bidCount; $i++) {
                // Ensure different bidder from previous
                do {
                    $bidderId = $bidderPool[$i % count($bidderPool)];
                } while ($bidderId === $lastBidderId && count($bidderPool) > 1);

                $currentAmount += (float) $auction->bid_increment * rand(1, 3);
                $lastBidderId = $bidderId;

                $bid = new Bid([
                    'auction_id' => $auction->id,
                    'user_id' => $bidderId,
                    'amount' => $currentAmount,
                    'is_auto_bid' => ($i > 2 && rand(0, 1)),
                ]);
                $bid->created_at = $auction->starts_at->copy()->addHours($i * 6 + rand(1, 5));
                $bid->updated_at = $bid->created_at;
                $bid->save();
            }

            $auction->update([
                'current_price' => $currentAmount,
                'bid_count' => $bidCount,
                'winner_id' => $lastBidderId,
            ]);
        }
    }

    private function seedAutoBids(): void
    {
        $activeAuctions = Auction::where('status', 'active')->take(4)->get();
        $users = User::where('role', 'user')->pluck('id')->toArray();

        $autoBidCount = 0;
        foreach ($activeAuctions as $auction) {
            if ($autoBidCount >= 5) break;

            $bidders = array_values(array_diff($users, [$auction->user_id]));
            shuffle($bidders);

            AutoBid::create([
                'auction_id' => $auction->id,
                'user_id' => $bidders[0],
                'max_amount' => (float) $auction->current_price + (float) $auction->bid_increment * rand(5, 20),
                'is_active' => true,
            ]);
            $autoBidCount++;
        }
    }

    private function seedAuctionQuestions(): void
    {
        $users = User::where('role', 'user')->pluck('id')->toArray();
        $auctions = Auction::whereIn('status', ['active', 'ended'])->get();

        $questions = [
            ['q' => '배송비 포함인가요?', 'a' => '네, 택배비 포함 가격입니다.'],
            ['q' => '직거래 가능한 지역이 어디인가요?', 'a' => '서울 강남, 판교 지역 가능합니다.'],
            ['q' => '사용 기간이 정확히 어떻게 되나요?', 'a' => '약 6개월 정도 사용했습니다.'],
            ['q' => '정품 인증 가능한가요?', 'a' => '네, 정품 영수증 및 보증서 함께 드립니다.'],
            ['q' => '기스나 흠집이 있나요?', 'a' => '사용감은 약간 있지만 기스는 없습니다.'],
            ['q' => '환불이 가능한가요?', 'a' => null], // unanswered
            ['q' => '부속품이 모두 포함되어 있나요?', 'a' => '네, 구성품 모두 포함되어 있습니다.'],
            ['q' => '색상 변경 가능한가요?', 'a' => null], // unanswered
            ['q' => '보증기간이 남아있나요?', 'a' => '네, 2027년 3월까지 보증기간 남아있습니다.'],
            ['q' => '추가 사진 올려주실 수 있나요?', 'a' => '네, 추가 사진 업로드했습니다. 확인 부탁드립니다.'],
            ['q' => '해외 배송도 가능한가요?', 'a' => null], // unanswered
            ['q' => '구매 후 사용 설명 도와주실 수 있나요?', 'a' => '네, 기본적인 사용법은 안내해 드리겠습니다.'],
        ];

        foreach ($questions as $i => $qa) {
            $auction = $auctions[$i % $auctions->count()];
            // Pick a questioner who is not the seller
            $questioners = array_values(array_diff($users, [$auction->user_id]));

            $question = new AuctionQuestion([
                'auction_id' => $auction->id,
                'user_id' => $questioners[array_rand($questioners)],
                'question' => $qa['q'],
                'answer' => $qa['a'],
                'answered_at' => $qa['a'] ? now()->subDays(rand(0, 5))->subHours(rand(1, 12)) : null,
            ]);
            $question->created_at = now()->subDays(rand(1, 7));
            $question->updated_at = now()->subDays(rand(0, 5));
            $question->save();
        }
    }

    private function seedInquiries(): void
    {
        $users = User::where('role', 'user')->pluck('id')->toArray();
        $admin = User::where('role', 'admin')->first();

        $inquiryData = [
            [
                'subject' => '결제 오류 문의',
                'status' => 'closed',
                'messages' => [
                    ['from' => 'user', 'msg' => '안녕하세요, 결제 시 카드 오류가 발생합니다. 확인 부탁드립니다.'],
                    ['from' => 'admin', 'msg' => '안녕하세요, 어떤 카드사를 사용하고 계신가요? 오류 메시지 내용을 알려주시면 확인해 드리겠습니다.'],
                    ['from' => 'user', 'msg' => '신한카드이고, "결제 처리 실패" 메시지가 나옵니다.'],
                    ['from' => 'admin', 'msg' => '확인 결과 일시적인 PG사 연동 오류였습니다. 현재 정상 복구되었으니 다시 시도해 주세요.'],
                ],
            ],
            [
                'subject' => '낙찰 후 배송 문의',
                'status' => 'open',
                'messages' => [
                    ['from' => 'user', 'msg' => '낙찰 받은 상품의 배송이 언제 시작되나요?'],
                    ['from' => 'admin', 'msg' => '판매자에게 확인 후 안내드리겠습니다. 보통 결제 완료 후 2-3일 이내 발송됩니다.'],
                ],
            ],
            [
                'subject' => '회원 탈퇴 요청',
                'status' => 'closed',
                'messages' => [
                    ['from' => 'user', 'msg' => '회원 탈퇴를 하고 싶습니다. 절차를 알려주세요.'],
                    ['from' => 'admin', 'msg' => '진행 중인 경매나 미결제 건이 있는지 확인 후 처리해 드리겠습니다.'],
                    ['from' => 'user', 'msg' => '현재 진행 중인 거래는 없습니다.'],
                    ['from' => 'admin', 'msg' => '확인되었습니다. 탈퇴 처리 완료했습니다. 이용해 주셔서 감사합니다.'],
                ],
            ],
            [
                'subject' => '판매자 신고',
                'status' => 'open',
                'messages' => [
                    ['from' => 'user', 'msg' => '판매자가 상품 설명과 다른 제품을 보냈습니다. 환불 처리 부탁드립니다.'],
                    ['from' => 'admin', 'msg' => '불편을 끼쳐 드려 죄송합니다. 상품 사진과 주문 내역을 보내주시면 확인 후 조치하겠습니다.'],
                    ['from' => 'user', 'msg' => '사진 첨부했습니다. 색상이 완전히 다릅니다.'],
                ],
            ],
            [
                'subject' => '경매 등록 방법 문의',
                'status' => 'closed',
                'messages' => [
                    ['from' => 'user', 'msg' => '처음 경매에 물건을 올리려고 하는데 방법을 잘 모르겠습니다.'],
                    ['from' => 'admin', 'msg' => '마이페이지 > 경매 등록 메뉴에서 상품 정보, 시작가, 경매 기간을 설정하시면 됩니다. 상세 가이드 링크 보내드리겠습니다.'],
                    ['from' => 'user', 'msg' => '감사합니다! 잘 등록했습니다.'],
                ],
            ],
            [
                'subject' => '자동입찰 설정 오류',
                'status' => 'open',
                'messages' => [
                    ['from' => 'user', 'msg' => '자동입찰을 설정했는데 최대 금액까지 입찰이 안 되고 있습니다.'],
                    ['from' => 'admin', 'msg' => '해당 경매 번호를 알려주시면 확인해 드리겠습니다.'],
                ],
            ],
        ];

        foreach ($inquiryData as $i => $data) {
            $userId = $users[$i % count($users)];

            $inquiry = new Inquiry([
                'user_id' => $userId,
                'subject' => $data['subject'],
                'status' => $data['status'],
            ]);
            $inquiry->created_at = now()->subDays(rand(3, 14));
            $inquiry->updated_at = now()->subDays(rand(0, 3));
            $inquiry->save();

            foreach ($data['messages'] as $j => $msg) {
                $message = new InquiryMessage([
                    'inquiry_id' => $inquiry->id,
                    'user_id' => $msg['from'] === 'admin' ? $admin->id : $userId,
                    'message' => $msg['msg'],
                ]);
                $message->created_at = $inquiry->created_at->copy()->addHours($j * 2 + rand(1, 3));
                $message->updated_at = $message->created_at;
                $message->save();
            }
        }
    }

    private function seedPayments(): void
    {
        $endedWithWinner = Auction::where('status', 'ended')
            ->whereNotNull('winner_id')
            ->get();

        $statuses = ['paid', 'paid', 'pending', 'paid', 'pending'];

        foreach ($endedWithWinner as $i => $auction) {
            $status = $statuses[$i % count($statuses)];

            $payment = new Payment([
                'auction_id' => $auction->id,
                'user_id' => $auction->winner_id,
                'amount' => $auction->current_price,
                'pg_tid' => $status === 'paid' ? 'PG' . now()->format('YmdHis') . str_pad($i + 1, 4, '0', STR_PAD_LEFT) : null,
                'status' => $status,
                'paid_at' => $status === 'paid' ? $auction->ends_at->copy()->addDays(rand(1, 2)) : null,
            ]);
            $payment->created_at = $auction->ends_at->copy()->addHours(rand(1, 12));
            $payment->updated_at = $auction->ends_at->copy()->addDays(rand(1, 3));
            $payment->save();
        }
    }

    private function seedAuctionViewers(): void
    {
        $users = User::where('role', 'user')->pluck('id')->toArray();
        $activeAuctions = Auction::where('status', 'active')->get();

        foreach ($activeAuctions as $auction) {
            // 3-6 random viewers per active auction
            $viewerIds = collect($users)->shuffle()->take(rand(3, 6));

            foreach ($viewerIds as $userId) {
                AuctionViewer::create([
                    'auction_id' => $auction->id,
                    'user_id' => $userId,
                    'last_seen_at' => now()->subMinutes(rand(1, 120)),
                ]);
            }
        }
    }
}
