FROM python:3.12-slim
WORKDIR /app
COPY requirements-phase5.txt .
RUN pip install --no-cache-dir -r requirements-phase5.txt
COPY . .
RUN useradd -m appuser
USER appuser
CMD ["uvicorn","main:app","--host","0.0.0.0","--port","8001"]
