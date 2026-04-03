# BidWar - 실시간 경매 플랫폼

Laravel 13.x 기반의 실시간 경매 입찰 플랫폼입니다. Laravel Reverb(WebSocket)를 활용한 실시간 입찰, 자동 마감 연장(스나이핑 방지), 자동 입찰 에이전트, 즉시구매, 이니시스 PG 결제 연동 등 경매 플랫폼에 필요한 핵심 기능을 제공합니다.

## 주요 기능

- **실시간 입찰** - WebSocket(Laravel Reverb + Echo)을 통한 실시간 입찰 및 가격 갱신
- **자동 마감 연장** - 마감 직전 입찰 시 자동으로 마감 시간 연장 (스나이핑 방지)
- **자동 입찰 에이전트** - 최대 금액 설정 후 자동으로 입찰 대행
- **즉시구매** - 즉시구매가로 경매 즉시 낙찰
- **낙찰 알림** - 이메일 + 인앱 알림으로 낙찰 결과 통지
- **이니시스 결제** - KG이니시스 PG 연동을 통한 안전한 결제
- **관리자 대시보드** - 카테고리, 경매, 사용자, 문의, 결제 통합 관리
- **경매 상품 Q&A** - 상품별 질문/답변 게시판
- **채팅형 1:1 문의** - 실시간 채팅 방식의 고객 문의 시스템
- **다중 이미지 업로드** - 상품 이미지 다중 업로드 및 갤러리 뷰

## 기술 스택

| 구분 | 기술 |
|------|------|
| 백엔드 | Laravel 13.x |
| 프론트엔드 | Blade + Tailwind CSS 3.x + Alpine.js 3.x |
| 실시간 | Laravel Reverb + Echo |
| 인증 | Laravel Breeze (Blade) |
| 결제 | KG이니시스 (INIStdPay) |
| DB | SQLite (개발) / MySQL (프로덕션) |
| 큐 | Laravel Queue (database) |
| 이미지 | Intervention Image |

## 설치 방법

```bash
git clone https://github.com/kagla/live-auction-bidding-platform.git
cd live-auction-bidding-platform
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan storage:link
npm install && npm run build
```

## 실행 방법

```bash
php artisan serve
php artisan reverb:start    # WebSocket
php artisan queue:work      # 큐 워커
php artisan schedule:work   # 스케줄러 (경매 자동 종료/활성화)
```

## 테스트 계정

| 역할 | 이메일 | 비밀번호 |
|------|--------|----------|
| 관리자 | admin@bidwar.kr | password |
| 테스트1 | test1@bidwar.kr | password |
| 테스트2 | test2@bidwar.kr | password |
| 테스트3 | test3@bidwar.kr | password |
| 테스트4 | test4@bidwar.kr | password |
| 테스트5 | test5@bidwar.kr | password |

## 테스트

```bash
php artisan test
```

## 데모

https://live-auction.gnuboard.net

## 라이선스

MIT
