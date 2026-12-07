<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>Admin Login</title>
</head>
<body>

    <h2>تسجيل دخول المدير</h2>
@if($errors->any())
    <div style = "color:red">
        {{ $errors->first() }}
</dive>
@endif


    <form action="{{ route('admin.login.submit') }}" method="POST">

        @csrf

        <label>رقم الهاتف:</label>
        <input type="text" name="phone">

        <br><br>

        <label>كلمة المرور:</label>
        <input type="password" name="password">

        <br><br>

        <button type="submit">تسجيل الدخول</button>

    </form>

</body>