## **Build Docker Image on Windows**

1. Install docker image
2. Install MinGw
    -   Link: https://sourceforge.net/project/showfiles.php?group_id=2435&package_id=240780
    -   After you run it, please install using this program: `mingw32-make` for **bin**
    -   To use it easier please copy `mingw32-make.exe` in **bin** then rename it to `make.exe`
    -   Use `Windows-Logo + R` > Write `system.cpl ,3` > Ok > In tab `Advanced` > `Environment Variables...` > `Path` > Add **bin** location like `C:\MinGW\bin` > 3 times OK. Now you can use make commmand in console like in CMD or in VSC Terminal.
3. Run `make setup-win` when using this project for the first time

### To write composer command use `make cli` to go inside the **app** container