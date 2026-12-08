# Architecture

```mermaid
flowchart LR
 B[Browser] -->|localhost:8080| N[Nginx / React TypeScript]
 N -->|API proxy| L[Apache / Laravel]
 L --> S[(SQL Server)]
 L -->|Internal key| A[FastAPI]
 A --> C[Claude or mock]
 L --> R[(Redis queue and locks)]
 R --> W[Laravel worker]
 W --> S
 W --> Z[(Azurite)]
 B -->|Signed read URL localhost:10010| Z
 I[Init: readiness, migrate, seed] --> S
 I -. startup dependency .-> L
 I -. startup dependency .-> W
```

The browser never calls Claude or SQL Server directly. Only frontend and blob ports are published on loopback. SQL, Redis and AI run on the Compose network. The worker uses the same PHP image as API and init. SQL, Redis and blob have independent named volumes. The AI service is a drafting boundary; Laravel is the authorization and validation boundary. Signed blob URLs are bearer capabilities and should not be logged or shared. The benchmark uses a separate Compose project and volumes.
