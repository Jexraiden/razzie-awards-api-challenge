# Handoff — Read-Only Awards Production Design Context

## Purpose

Preserve the recent architecture discussion for an optional system design companion to the challenge. This is explanatory context, not a new challenge requirement or an accepted deployment decision. The challenge requirements and [Technical Spike 001](../spikes/001-sqlite-in-memory.md) remain authoritative for implementation and evidence.

## Intended production scenario

Imagine a small web application that displays award results and supports read-only filters. The dataset is small, changes rarely, and can be reconstructed from a versioned CSV. This profile makes independent local copies of the data practical: requests do not need to coordinate writes across workers or replicas.

## Proposed topology and data flow

1. Package application code and a specific CSV version together for a release.
2. Run multiple application replicas, potentially as Kubernetes Pods. Each Pod contains serving workers; each worker initializes its own SQLite `:memory:` database from that release's CSV.
3. Expose a Pod to traffic only after its serving workers can return complete data. Use a readiness check for this purpose; a simple process-alive check is insufficient.
4. Route reads and filters through a load balancer to ready replicas. Scale read capacity by adding replicas, subject to measured CPU, memory, startup, and latency limits.
5. For a dataset update, deploy a new version of code and CSV together and replace replicas gradually. Avoid changing a CSV in place while older workers remain active, which could make replicas return different versions.

Kubernetes can schedule and replace Pods and route traffic to ready instances; it does not synchronize databases inside the Pods. With SQLite `:memory:`, every connection has an independent database and closing a connection destroys its data. The spike therefore proposes initialization at worker startup plus recovery before a dynamic request if the connection has been recreated.

## Trade-offs to defend

| Choice | Benefit | Cost or constraint |
| --- | --- | --- |
| SQLite in memory per worker | Embedded storage, no external database, independent read traffic; satisfies the challenge's in-memory requirement. | Memory and import work grow with worker count and replicas. Connection loss requires reconstruction from the CSV. |
| Local SQLite file per Pod | Independent read replicas and data survives a connection close within the Pod. | A separate file is needed per Pod; versioned rollout is still required. A disk-backed file does not satisfy this challenge's in-memory requirement. |
| One SQLite file shared across Pods | A single apparent data copy. | Network filesystem latency and locking make it a poor default, particularly with writes; SQLite recommends avoiding direct simultaneous access from many computers. |
| Shared client-server database | Centralized updates and coordination, better fit for frequent writes or larger mutable datasets. | Adds infrastructure and does not meet this challenge's embedded in-memory requirement. |

Read scaling is plausible because the proposed application has no shared writes. It is not unlimited: per-worker copies consume memory, every new worker imports the CSV, and cold starts can delay readiness. Filters may need indexes as data grows. A small bounded concurrency test in the spike established correctness for that scenario, not production throughput or a service-level target.

## Architectural assessment

For the stated small, read-only, rarely updated awards application, the approach is coherent and can scale horizontally by adding identical, ready replicas. It is a conditional choice rather than a general default for mutable production applications. If data volume, update frequency, or consistency needs grow, reassess the storage model. The [proposed ADR](../adr/001-octane-sqlite-in-memory.md) still requires owner review; the optional system design should distinguish observed spike behavior from unmeasured production capacity. Experimental diagnostic routes and worker identifiers must not appear in the production API.

## Reference documentation

- [SQLite in-memory database lifetime and connection isolation](https://sqlite.org/inmemorydb.html)
- [SQLite guidance on network filesystems and concurrent writers](https://www.sqlite.org/whentouse.html)
- [Kubernetes readiness and startup probes](https://kubernetes.io/docs/concepts/workloads/pods/probes/)
- [Kubernetes volume lifetimes](https://kubernetes.io/docs/concepts/storage/volumes/)
- [Laravel Octane workers and recycling](https://laravel.com/docs/12.x/octane)
