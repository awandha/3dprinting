<!DOCTYPE html>
<html>
<head>
    <title>Upload 3D Model</title>
</head>
<body>
    <h1>Upload 3D File (.stl, .obj)</h1>
    <form action="/upload" method="post" enctype="multipart/form-data">
        <input type="file" name="model_file" required>
        <button type="submit">Upload</button>
    </form>
</body>
</html>
