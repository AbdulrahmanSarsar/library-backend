

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
</head>
<body>

    <h1>تم تسجيل دخول المدير بنجاح</h1>

    <form action="{{ route('admin.logout') }}" method="POST">
        @csrf
        <button type="submit">تسجيل الخروج</button>
    </form>

</body>
</html>