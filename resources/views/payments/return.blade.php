<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>결제 처리중...</title></head>
<body>
<p>결제 처리중입니다. 잠시만 기다려주세요...</p>
<form id="return_form" method="POST" action="{{ route('payments.approve', $auctionId) }}">
    <input type="hidden" name="_token" value="{{ csrf_token() }}">
    @foreach($data as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
</form>
<script>
    document.getElementById('return_form').submit();
</script>
</body>
</html>
