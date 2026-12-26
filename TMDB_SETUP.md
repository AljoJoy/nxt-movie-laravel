# TMDB setup

The app uses TMDB for title search and recommendation candidates. Requests are made by Laravel; the credential must never be placed in a `VITE_` variable or sent to the browser.

1. Create a TMDB account and request an API Read Access Token from the account's API settings.
2. Put the token in the server-side `.env` file:

    ```dotenv
    TMDB_API_READ_ACCESS_TOKEN=your_read_access_token
    ```

3. Clear cached Laravel configuration after changing the environment:

    ```powershell
    php artisan config:clear
    ```

4. Run migrations and start the app:

    ```powershell
    php artisan migrate
    composer run dev
    ```

If the token is missing or TMDB is unavailable, search and recommendation requests return an explicit error for the UI to display.

Display this attribution wherever TMDB-powered content is shown:

> This product uses the TMDB API but is not endorsed or certified by TMDB.

See the [TMDB API documentation](https://developer.themoviedb.org/docs) for API usage and branding requirements.
