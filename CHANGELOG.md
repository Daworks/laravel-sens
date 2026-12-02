# 변경 이력

이 파일은 [Keep a Changelog](https://keepachangelog.com/) 형식을 따르며,
버전은 [유의적 버전](https://semver.org/lang/ko/)을 따릅니다.

## [1.5.0] - 2026-12-03

### 추가

- `guzzlehttp/guzzle` 8을 지원합니다. 의존성 제약을 `^7.2`에서 `^7.2|^8.0`으로 넓혔고,
  CI가 라라벨·PHP 조합마다 Guzzle 7과 8을 모두 설치해 테스트합니다.

### 수정

- Guzzle 8에서 응답 없이 실패한 요청(`RequestException`)이 `SensException`이 아니라
  `Error`(`Call to undefined method getResponse()`)로 터지던 문제를 고쳤습니다. Guzzle 8은
  응답이 있는 실패만 `ResponseException`으로 던지고 `RequestException`에서는
  `getResponse()`를 없앴습니다. 이제 두 버전 모두 응답이 있으면 상태 코드와 본문을 담고,
  없으면 상태 코드 없이 `SensException`으로 감쌉니다.
- `http_timeout` / `http_connect_timeout`에 `"10"` 같은 숫자 문자열이 들어와도 숫자로 바꿔
  넘깁니다. 예전에 퍼블리시한 설정 파일은 `env()` 값을 `(int)`로 감싸지 않는데, Guzzle 8은
  문자열 타임아웃을 요청 시점에 `InvalidArgumentException`으로 거부합니다. 숫자가 아닌 값은
  기본값(5초 / 10초)을 씁니다.

### 확인

- Guzzle 8은 헤더 값으로 문자열만 받고, HTTP 메서드를 받은 대소문자 그대로 보냅니다. 서명
  헤더(`x-ncp-apigw-timestamp` 등)는 이미 문자열로, 메서드는 대문자로 보내고 있었으며, 이를
  고정하는 회귀 테스트를 추가했습니다.

## [1.4.0] - 2026-08-07

### 추가

- `SmsMessage::to()`가 수신자별 본문·제목 오버라이드를 받습니다. SENS는
  `messages[].content` / `messages[].subject`가 있으면 기본값 대신 그 값을 쓰므로,
  치환처럼 수신자마다 본문이 다른 발송도 한 요청(최대 100명)에 실을 수 있습니다.
  NCloud가 권장하는 방식입니다 — 같은 메시지를 건별 요청 N건으로 보내면 처리가
  지연될 수 있고, 한 요청에 최대 100명까지 싣는 것이 좋다고 안내했습니다(2026-08).
- `SmsMessage::MAX_MESSAGES`(100)를 넘겨 수신자를 더 실으려 하면
  `InvalidArgumentException`으로 즉시 알립니다. SENS에 보내고 나서야 거절당하는
  것보다 낫습니다.
- HTTP 타임아웃 설정(`http_connect_timeout` 기본 5초, `http_timeout` 기본 10초)을
  추가했습니다. 이전에는 Guzzle 기본값(무제한)이라 SENS가 응답을 물고 있으면
  호출한 쪽(큐 워커 등)이 한없이 붙들렸습니다.

### 변경

- `rate_limit` 기본값을 0(제한 없음)으로 바꿨습니다. SENS에는 API 호출 속도 제한이
  없고, 429는 일일 발송 한도 초과를 뜻한다고 NCloud가 공식 확인했습니다(2026-08).

## [1.3.2] - 2026-08-06

### 수정

- 알림톡 서비스 아이디가 `null`이어도 클라이언트를 만들 수 있게 했습니다. `1.3.1`에서
  SMS 쪽은 빈 자격 증명을 견디게 했지만 알림톡 생성자만 값을 그대로 읽고 있어서, 설정
  파일을 퍼블리시한 뒤 `env('SENS_ALIMTALK_SERVICE_ID')`를 기본값 없이 두면 컨테이너가
  객체를 만드는 시점에 `TypeError`가 났습니다. 이제 SMS와 똑같이 빈 문자열로 받습니다.

### 문서

- README를 한국어로 다시 쓰고 설정 8개 항목의 지침을 채웠습니다.
- 변경 이력을 이 파일로 분리했습니다.

## [1.3.1] - 2026-08-06

### 수정

- 자격 증명이 비어 있어도 클라이언트를 만들 수 있게 했습니다. 이전에는 설정값이 `null`이면
  컨테이너가 객체를 만드는 시점에 `TypeError`가 나서, 설정이 비었다는 사실을 알릴 자리조차
  없이 애플리케이션이 죽었습니다. 값이 비었는지는 실제로 발송하거나 조회할 때
  `SensException`으로 알립니다.

## [1.3.0] - 2026-08-06

### 추가

- 초당 발송 건수를 적어 두는 `rate_limit` 설정 (기본값 `30`, 환경 변수 `SENS_RATE_LIMIT`).
  패키지가 발송 속도를 직접 조절하지는 않으며, 실제 속도 제한은 이 값을 읽어 애플리케이션에서
  구현합니다.

## [1.2.0] - 2026-08-06

### 변경

- 라이선스를 MIT에서 Apache License 2.0으로 바꿨습니다. 원본인
  [seungmun/laravel-sens](https://github.com/seungmun/laravel-sens)의 MIT 저작권 고지는
  [NOTICE](NOTICE) 파일에 그대로 보존되어 있으며, 원본에서 유래한 부분에는 해당 고지가
  계속 적용됩니다.

## [1.1.0] - 2026-08-06

### 추가

- 발송 결과 추적. `requestId`로 발송 요청에 속한 메시지 목록을 조회하고, `messageId`로 개별
  메시지의 수신 상태를 확인할 수 있습니다.
- 예약 발송 상태 조회 및 취소.
- 라라벨 13.x 지원.

### 변경

기존 발송 코드는 그대로 동작합니다.

- `Sms::send()` / `AlimTalk::send()`가 `void` 대신 `SendResponse`를 반환합니다.
- 두 Notification 채널의 `send()`에서 `: void` 반환 타입 선언이 제거되었습니다.
  채널을 상속해 재정의한 경우 시그니처를 맞춰 주십시오.
- `Contracts\Sens` 인터페이스에 조회 메서드가 추가되었습니다.
  이 인터페이스를 직접 구현한 코드가 있다면 새 메서드를 구현해야 합니다.
- SMS/알림톡 클라이언트가 컨테이너에 싱글톤으로 등록되어,
  채널 밖에서도 `app(Sms::class)` 또는 `Sens` 파사드로 사용할 수 있습니다.
- MMS 첨부 파일이 현재 API 명세에 맞춰 **업로드 후 파일 아이디로 발송**하는 방식으로 바뀌었습니다.
  `SmsMessage::file()`을 쓰던 코드는 그대로 동작하며, 발송할 때 업로드도 함께 처리합니다.
- 발신 번호를 `config/laravel-sens.php`의 `sms_from`으로도 설정할 수 있습니다.
  기존 `config/services.php` 설정이 있으면 그 값이 우선합니다.

### 수정

- `AlimTalkMessage::setSchedule()`이 값을 설정하지 못하던 문제를 고쳤습니다.
  더불어 스케줄 코드를 지정하지 않은 경우 요청에 `scheduleCode: null`을 보내지 않습니다.

## [1.0.0] - 2025-07-29

### 추가

- [seungmun/laravel-sens](https://github.com/seungmun/laravel-sens)를 포크해 라라벨
  9.x ~ 12.x에서 동작하도록 고친 첫 릴리즈입니다.

[1.5.0]: https://github.com/Daworks/laravel-sens/compare/1.4.0...1.5.0
[1.4.0]: https://github.com/Daworks/laravel-sens/compare/1.3.2...1.4.0
[1.3.2]: https://github.com/Daworks/laravel-sens/compare/1.3.1...1.3.2
[1.3.1]: https://github.com/Daworks/laravel-sens/compare/1.3.0...1.3.1
[1.3.0]: https://github.com/Daworks/laravel-sens/compare/1.2.0...1.3.0
[1.2.0]: https://github.com/Daworks/laravel-sens/compare/1.1.0...1.2.0
[1.1.0]: https://github.com/Daworks/laravel-sens/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/Daworks/laravel-sens/releases/tag/1.0.0
