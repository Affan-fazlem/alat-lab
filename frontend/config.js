window.APP_CONFIG = {
  // Lokal:
  // http://localhost:8000/backend/api
  //
  // GitHub Pages:
  // Ganti dengan URL backend PHP yang sudah di-deploy, contoh:
  // https://domain-backend-anda.com/api
  API_BASE_URL:
    location.hostname === "localhost" || location.hostname === "127.0.0.1"
      ? `${location.origin}/backend/api`
      : "https://GANTI-DENGAN-URL-BACKEND-ANDA/api"
};
