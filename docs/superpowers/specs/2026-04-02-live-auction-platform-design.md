# 실시간 경매 플랫폼 — 설계 문서

## 개요

온라인 경매의 긴장감을 구현한 풀스택 경매 시스템. Laravel 13.x + Blade + Reverb(WebSocket)을 활용하여 실시간 입찰, 자동 연장, 낙찰 알림, 이니시스 결제까지 구현한다.

**리포지토리:** `live-auction-bidding-platform`
**레시피 원본:** https://sir.kr/vibe-coding/recipes/85 (7단계) + 확장 3단계

## 기술 스택

| 영역 | 기술 |
|------|------|
| 백엔드 | Laravel 13.x |
| 데이터베이스 | 개발: SQLite / 프로덕션: MySQL |
| 프론트엔드 | Blade + Tailwind CSS 3.x + Alpine.js 3.x |
| 실시간 | Laravel Reverb (WebSocket) + Laravel Echo |
| 인증 | Laravel Breeze (Blade) |
| 알림 | Laravel Notification (mail + database) |
| 큐 | Laravel Queue (database driver) |
| 스케줄링 | Laravel Scheduler |
| 결제 | 이니시스 PG (INIStdPay) |
| 이미지 | Intervention Image (리사이징) |
| 스토리지 | Laravel Storage (public disk) |

## 아키텍처

```
브라우저 (Alpine.js + Laravel Echo)
    ↕ HTTP              ↕ WebSocket
Laravel 13.x            Laravel Reverb
(Blade + Controllers)   (WS Server)
    ↕                       ↕
SQLite/MySQL    Queue(database)    Scheduler(1분)
                    ↓
            Mail(낙찰 알림)    이니시스 PG
```

모놀리식 아키텍처. 실시간 기능은 Reverb WebSocket으로 처리하고, 무거운 작업(메일 발송, 이미지 리사이징)은 Queue로 비동기 처리한다.

## 데이터베이스 스키마 (11개 테이블)

### users (레시피 원본 + role 추가)
```
id, name, email, password, role(enum: user/admin), timestamps
```

### categories (신규)
```
id, name, slug, description(nullable), sort_order(default:0), is_active(default:true), timestamps
```

### auctions (레시피 원본 + category_id 추가, image 컬럼 제거)
```
id, user_id(FK→users), category_id(FK→categories), title, description,
starting_price(12,2), current_price(12,2 default:starting_price), buy_now_price(12,2 nullable),
bid_increment(10,2 default:1000), bid_count(default:0),
starts_at, ends_at, status(enum: pending/active/ended),
winner_id(FK→users nullable), timestamps

인덱스: (status, ends_at), (user_id)
```

### auction_images (신규 — 다중 이미지)
```
id, auction_id(FK→auctions), path, sort_order(default:0), timestamps
```

### bids (레시피 원본 그대로)
```
id, auction_id(FK→auctions), user_id(FK→users), amount(12,2),
is_auto_bid(default:false), timestamps

인덱스: (auction_id, created_at), (user_id)
```

### auto_bids (레시피 원본 그대로)
```
id, auction_id(FK→auctions), user_id(FK→users), max_amount(12,2),
is_active(default:true), timestamps

유니크: (auction_id, user_id)
```

### auction_viewers (레시피 원본 그대로)
```
id, auction_id(FK→auctions), user_id(FK→users), last_seen_at

유니크: (auction_id, user_id)
```

### auction_questions (신규 — 상품 Q&A)
```
id, auction_id(FK→auctions), user_id(FK→users),
question(text), answer(text nullable), answered_at(nullable), timestamps
```

### inquiries (신규 — 1:1 문의)
```
id, user_id(FK→users), subject, status(enum: open/closed), timestamps
```

### inquiry_messages (신규 — 문의 메시지)
```
id, inquiry_id(FK→inquiries), user_id(FK→users), message(text), timestamps
```

### payments (신규 — 이니시스 결제)
```
id, auction_id(FK→auctions), user_id(FK→users), amount(12,2),
pg_tid(이니시스 거래ID), status(enum: pending/paid/failed/refunded),
paid_at(nullable), timestamps
```

## 10단계 구현 흐름

### Step 1: 프로젝트 초기 설정
- Laravel 13.x + Breeze(Blade) + Reverb + Tailwind + Alpine.js 설치
- .env 설정 (DB_CONNECTION=sqlite, QUEUE_CONNECTION=database, BROADCAST_DRIVER=reverb)
- Queue 테이블, users.role 컬럼, categories 테이블 마이그레이션 포함
- 기대 결과: 인증 시스템 동작, Reverb WebSocket 설정 완료

### Step 2: 데이터베이스 스키마 & 모델
- 11개 테이블 마이그레이션 실행
- Eloquent 모델 + 관계 설정 (Auction, Bid, Category, AuctionImage, AutoBid, AuctionViewer, AuctionQuestion, Inquiry, InquiryMessage, Payment)
- Auction 모델 헬퍼: isActive(), timeRemaining()
- CategorySeeder로 기본 카테고리 데이터
- 기대 결과: 모든 마이그레이션 성공, tinker로 관계 확인

### Step 3: 경매 상품 등록 & 목록
- AuctionController (index, create, store, show, edit, update)
- 카테고리별·상태별 필터링, 검색, 페이지네이션(15개), 종료 임박 순 정렬
- 다중 이미지 업로드 (무제한, 개당 2MB), Intervention Image로 썸네일(300px)+원본(1200px) 리사이징
- StoreAuctionRequest 검증 (title, description, images, category_id, starting_price, buy_now_price, bid_increment, starts_at, ends_at)
- Blade 뷰: 3열 카드 그리드, Alpine.js 카운트다운, 이미지 갤러리
- 기대 결과: 경매 등록/수정, 이미지 업로드, 목록 필터링, 카운트다운 동작

### Step 4: 실시간 입찰 (WebSocket)
- BidController::store() — 트랜잭션 + lockForUpdate() 동시성 제어
- 검증: 경매 활성, 최소 금액(current_price + bid_increment), 본인 최고가 재입찰 방지, 본인 경매 입찰 방지
- 마감 5분 전 입찰 시 자동 5분 연장 → AuctionExtended 브로드캐스트
- BidPlaced 이벤트 → Channel('auction.{id}') 브로드캐스트
  - payload: current_price, bid_count, latest_bid(user_name, amount, time), ends_at
- Laravel Echo (resources/js/bootstrap.js) 설정
- Alpine.js로 실시간 가격·카운트다운·입찰 히스토리 UI 업데이트
- 기대 결과: 브라우저 2개로 실시간 입찰 확인

### Step 5: 경매 자동 종료 & 낙찰 알림
- CloseExpiredAuctions 명령어 (auctions:close-expired) — 매 1분 실행
  - ends_at <= now() && status=active 조회
  - 최고 입찰자 → winner_id 설정, status=ended
  - AuctionWonNotification (낙찰자, mail+database, Queue)
  - AuctionSoldNotification (판매자, mail+database, Queue)
  - AuctionEnded 브로드캐스트
- ActivatePendingAuctions 명령어 (auctions:activate-pending) — 매 1분 실행
  - starts_at <= now() && status=pending → status=active 전환
- Scheduler 등록 (withoutOverlapping, runInBackground)
- 알림 벨 아이콘 (네비게이션 바), 읽음 처리
- 기대 결과: 경매 자동 종료, 이메일/인앱 알림, 알림 벨 동작

### Step 6: 고급 기능
- **자동 입찰:** AutoBidController (설정/취소), AutoBidService::trigger($auction)
  - 입찰 발생 시 활성 자동입찰 중 current_price+단위 ≤ max_amount인 것 실행
  - 1회 트리거당 최대 1번, 본인 최고가면 스킵, max_amount 초과 시 is_active=false + 알림
- **즉시구매:** BuyNowController — buy_now_price로 즉시 낙찰, 알림 발송
- **입찰 히스토리:** MyBidController — 내 입찰 내역, 상태별 필터
- **판매자 대시보드:** MyAuctionController — 통계(총 경매, 진행중, 매출, 입찰수), 내 경매 목록
- **실시간 참여자 수:** AuctionViewer 테이블, 5분 이내 접근 카운트, Alpine.js 30초 갱신, ViewerCountUpdated 브로드캐스트
- **UI:** Confetti(입찰 성공), Toast(입찰 실패), 축하 모달(낙찰)
- 기대 결과: 자동 입찰, 즉시구매, 히스토리, 대시보드, 참여자 수 동작

### Step 7: 보안 & 성능 최적화
- **보안:** CSRF(@csrf), Rate Limiting(입찰 throttle:10,1), XSS(Blade 자동 이스케이핑), SQL Injection(Eloquent ORM)
- **성능:** DB 인덱스(status+ends_at, user_id), Eager Loading(with('user','bids')), 이미지 최적화(Queue 리사이징)
- **프로덕션 배포:** config:cache, route:cache, view:cache, npm run build
- **모니터링:** Laravel Telescope (개발), 일일 로그
- 기대 결과: Rate Limiting 동작, N+1 없음, 캐시 최적화

### Step 8: 관리자 대시보드 & 카테고리 관리 (확장)
- Admin 미들웨어 (role=admin 체크)
- Admin\CategoryController — 카테고리 CRUD (이름, slug, 정렬, 활성/비활성)
- Admin\AuctionController — 전체 경매 목록, 정지(suspend), 삭제
- Admin\UserController — 사용자 목록, 역할 변경, 정지(ban)
- Admin\DashboardController — 통계 카드(총 경매, 진행중, 총 매출, 총 입찰), 최근 활동
- 관리자 사이드바 레이아웃
- 기대 결과: 카테고리 CRUD, 경매/사용자 관리, 통계 대시보드

### Step 9: Q&A & 채팅형 1:1 문의 (확장)
- **Q&A:** QuestionController — 경매 상세 페이지 탭에서 질문/답변
  - 질문: 로그인 사용자 누구나
  - 답변: 판매자 또는 관리자만
- **1:1 문의:** InquiryController — 채팅형 UI
  - 사용자: 문의 생성, 메시지 전송, 내 문의 목록
  - 관리자: Admin\InquiryController — 전체 문의, 답변, 종료(close)
- 카카오톡 스타일 채팅 버블 UI
- 기대 결과: Q&A 동작, 채팅 문의 전송/답변/종료

### Step 10: 이니시스 결제 연동 (확장)
- PaymentController — checkout(결제 페이지), process(결제 요청), callback(콜백)
- 낙찰 알림에서 "결제하기" 링크 → checkout 페이지
- 이니시스 INIStdPay 모듈 연동
- payments 테이블 상태 관리 (pending → paid/failed)
- 콜백 idempotency 체크 (중복 방지)
- 결제 완료/실패 알림
- Admin\PaymentController — 결제 내역 조회
- 기대 결과: 테스트 결제, 콜백 처리, 상태 관리

## 라우트 구조

### Public
```
GET  /                              → 홈 (진행중 경매 목록)
GET  /auctions                      → 경매 목록 (필터/검색/페이지네이션)
GET  /auctions/{auction}            → 경매 상세 (입찰, Q&A, 갤러리)
```

### Auth (middleware: auth)
```
# 경매
GET  /auctions/create               → 경매 등록 폼
POST /auctions                      → 경매 등록 처리
GET  /auctions/{auction}/edit       → 경매 수정 (pending만)
PUT  /auctions/{auction}            → 경매 수정 처리

# 입찰
POST /auctions/{auction}/bids       → 입찰 (throttle:10,1)
POST /auctions/{auction}/buy-now    → 즉시구매
POST /auctions/{auction}/auto-bid   → 자동 입찰 설정
DELETE /auctions/{auction}/auto-bid → 자동 입찰 취소

# Q&A
POST /auctions/{auction}/questions  → 질문 등록
POST /questions/{question}/answer   → 답변 (판매자/관리자)

# 마이페이지
GET  /my/bids                       → 내 입찰 내역
GET  /my/auctions                   → 판매자 대시보드
GET  /my/payments                   → 내 결제 내역
GET  /notifications                 → 알림 목록
POST /notifications/read-all        → 전체 읽음

# 1:1 문의
GET  /inquiries                     → 문의 목록
POST /inquiries                     → 문의 생성
GET  /inquiries/{inquiry}           → 문의 상세 (채팅)
POST /inquiries/{inquiry}/messages  → 메시지 전송

# 결제
GET  /payments/{auction}/checkout   → 결제 페이지
POST /payments/{auction}/process    → 이니시스 결제 요청
POST /payments/callback             → 이니시스 콜백
```

### Admin (middleware: auth, admin)
```
GET  /admin/dashboard                         → 통계 대시보드

# 카테고리
GET  /admin/categories                        → 목록
POST /admin/categories                        → 생성
PUT  /admin/categories/{category}             → 수정
DELETE /admin/categories/{category}           → 삭제

# 경매
GET  /admin/auctions                          → 전체 경매 목록
PATCH /admin/auctions/{auction}/suspend       → 정지
DELETE /admin/auctions/{auction}              → 삭제

# 사용자
GET  /admin/users                             → 목록
PATCH /admin/users/{user}/role                → 역할 변경
PATCH /admin/users/{user}/ban                 → 정지

# 문의
GET  /admin/inquiries                         → 전체 문의
GET  /admin/inquiries/{inquiry}               → 상세
POST /admin/inquiries/{inquiry}/messages      → 답변
PATCH /admin/inquiries/{inquiry}/close        → 종료

# 결제
GET  /admin/payments                          → 결제 내역
```

## WebSocket 이벤트

### Public Channel: auction.{id}
| 이벤트 | 트리거 | payload |
|--------|--------|---------|
| BidPlaced | 입찰 성공 시 | current_price, bid_count, latest_bid{user_name, amount, time}, ends_at |
| AuctionEnded | 경매 종료 시 | auction_id, winner_name, final_price |
| AuctionExtended | 마감 연장 시 | auction_id, new_ends_at |
| ViewerCountUpdated | 참여자 변동 | auction_id, viewer_count |

### Private Channel: App.Models.User.{id}
| 이벤트 | 트리거 | 내용 |
|--------|--------|------|
| DatabaseNotification | 낙찰, 판매완료, 자동입찰 실행, 문의 답변 | Laravel Notification 기본 포맷 |

## Controller 목록 (16개)

**일반 (10개):** AuctionController, BidController, BuyNowController, AutoBidController, QuestionController, MyBidController, MyAuctionController, InquiryController, PaymentController, NotificationController

**관리자 (6개):** Admin\DashboardController, Admin\CategoryController, Admin\AuctionController, Admin\UserController, Admin\InquiryController, Admin\PaymentController

## Blade 뷰 구조

```
resources/views/
├── layouts/app.blade.php           (공통: nav, 알림벨, footer)
├── auctions/
│   ├── index.blade.php             (3열 카드 그리드)
│   ├── create.blade.php            (등록 폼, 다중 이미지)
│   ├── edit.blade.php              (수정 폼)
│   └── show.blade.php              (상세: 갤러리, 입찰, 탭)
├── my/
│   ├── bids.blade.php              (내 입찰 내역)
│   ├── auctions.blade.php          (판매자 대시보드)
│   └── payments.blade.php          (내 결제 내역)
├── inquiries/
│   ├── index.blade.php             (문의 목록)
│   └── show.blade.php              (채팅 UI)
├── payments/checkout.blade.php     (결제 페이지)
├── notifications/index.blade.php   (알림 목록)
├── admin/
│   ├── dashboard.blade.php         (통계)
│   ├── categories/index.blade.php  (카테고리 CRUD)
│   ├── auctions/index.blade.php    (경매 관리)
│   ├── users/index.blade.php       (사용자 관리)
│   ├── inquiries/
│   │   ├── index.blade.php         (문의 관리)
│   │   └── show.blade.php          (문의 상세)
│   └── payments/index.blade.php    (결제 관리)
└── components/
    ├── auction-card.blade.php      (경매 카드)
    ├── bid-form.blade.php          (입찰 폼)
    ├── countdown.blade.php         (카운트다운)
    ├── image-gallery.blade.php     (이미지 갤러리)
    └── notification-bell.blade.php (알림 벨)
```

## Queue 작업 & Scheduler

### Queue Jobs (database driver)
- AuctionWonNotification (mail)
- AuctionSoldNotification (mail)
- 이미지 리사이징 (Intervention Image → 썸네일 300px + 원본 1200px)
- 결제 완료/실패 알림

### Scheduler
- `auctions:close-expired` — 매 1분, withoutOverlapping
- `auctions:activate-pending` — 매 1분, withoutOverlapping

## 에러 처리 & 엣지 케이스

| 시나리오 | 해결 |
|----------|------|
| 동시 입찰 충돌 | DB::transaction + lockForUpdate(). 먼저 Lock 획득 쪽 성공, 나머지 검증 실패 → 재시도 유도 |
| 스나이핑 (마감 직전 입찰) | ends_at까지 5분 미만 시 자동 +5분 연장, AuctionExtended 브로드캐스트 |
| 자동 입찰 무한 루프 | 1회 트리거당 최대 1번. 본인 최고가 스킵. max_amount 초과 시 is_active=false + 알림 |
| 결제 타임아웃/중복 | payments.status로 idempotency 체크. 24시간 미결제 시 관리자 알림 |
| WebSocket 끊김 | Laravel Echo 자동 재연결. 재연결 시 Ajax로 최신 상태 fetch. "연결 끊김" 배너 |
| 대용량 이미지 | 개당 2MB 제한. Queue에서 비동기 리사이징 (썸네일+원본) |

## 입력 검증 규칙

### 경매 등록 (StoreAuctionRequest)
- title: required|max:255
- description: required
- images: required|array|min:1
- images.*: image|max:2048
- category_id: required|exists:categories,id
- starting_price: required|numeric|min:1000
- buy_now_price: nullable|numeric|gt:starting_price
- bid_increment: required|numeric|min:100
- starts_at: required|date|after:now
- ends_at: required|date|after:starts_at|after:+1hour

### 입찰 (StoreBidRequest)
- amount: required|numeric|min:{current_price + bid_increment}
- 경매 활성 상태 확인
- 본인 최고가 재입찰 방지
- 본인 경매 입찰 방지

### 자동 입찰 (StoreAutoBidRequest)
- max_amount: required|numeric|gt:{current_price + bid_increment}
- 경매 활성 상태 확인
- 기존 자동 입찰 있으면 업데이트

## 제약 조건

- Laravel 13.x 필수
- Blade 템플릿 (React/Vue 사용 금지)
- Laravel Reverb로 WebSocket
- Laravel Breeze (Blade) 인증
- Tailwind CSS 3.x + Alpine.js 3.x
- 개발: SQLite / 프로덕션: MySQL
- 트랜잭션 + Lock으로 동시성 제어
- 이미지 업로드: 무제한 장수, 개당 2MB
- 입찰: throttle:10,1 (1분에 10회)
