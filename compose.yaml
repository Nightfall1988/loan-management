services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    ports:
      - "8000:8000"
    environment:
      APP_NAME: "Loan Management"
      APP_ENV: local
      APP_DEBUG: "true"
      APP_KEY: "base64:kX7hJzIEIqRKs1rssoid7mU4oeRAssGIoKr2GAj4lUk="
      APP_URL: "http://localhost:8000"

      LOG_CHANNEL: stderr
      LOG_LEVEL: debug

      DB_CONNECTION: pgsql
      DB_HOST: postgres
      DB_PORT: 5432
      DB_DATABASE: loan_management
      DB_USERNAME: loan_user
      DB_PASSWORD: loan_password

      CACHE_STORE: file
      SESSION_DRIVER: file
      QUEUE_CONNECTION: sync
    depends_on:
      postgres:
        condition: service_healthy
    restart: unless-stopped

  postgres:
    image: postgres:18
    environment:
      POSTGRES_DB: loan_management
      POSTGRES_USER: loan_user
      POSTGRES_PASSWORD: loan_password
    volumes:
      - postgres_data:/var/lib/postgresql
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U loan_user -d loan_management"]
      interval: 5s
      timeout: 5s
      retries: 20
      start_period: 5s
    restart: unless-stopped

volumes:
  postgres_data:
