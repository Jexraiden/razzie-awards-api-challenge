# Glossary

Fixed meaning of `docs/pipeline.md` terms. The implementation translates each term into the
platform mechanism; if a term is used in another sense, the translation silently fails.

| Term | Means | Not to be confused with | Section |
|---|---|---|---|
| **Pipeline** | An automated flow with its own purpose (application CI, deployment, infrastructure, release). A project usually has more than one | The configuration file — a pipeline can become one or several files | 1 |
| **Trigger event** | What starts a pipeline: main branch change, change proposal (PR/MR), version tag, manual, scheduling, completion of another pipeline | Event name of a platform (`push`, `merge_request_event`) | 1 |
| **Stage** | Unit of work with its own and verifiable delivery (validate, package, deploy in staging) | One command or one step — multiple commands form a stage | 2 |
| **Artifact** | What one stage produces and another consumes: container image, package, binary, infrastructure plan | Log or test report | 2, 4 |
| **Gate** | Condition that blocks progress until satisfied: testing, security analysis, coverage, human approval | Any execution conditional ("runs only on the main branch" is a trigger rule, not a gate) | 3 |
| **Bypass** | Who can go over a gate and under what conditions | Turn off the gate | 3 |
| **Environment** | Destination where a version runs, with its own configuration and access (staging, production) | Branch — the main branch can power multiple environments | 4 |
| **Promotion** | The same artifact advancing from one environment to the next, without rebuilding | New build for each environment (if the project does this, record it as a restriction with the reason) | 4 |
| **Human approval** | Gate at which an authorized person releases the advance | Change proposal code review | 3, 4 |
| **Rollback** | How to return to the previous version of an environment | Revert the commit | 4 |
| **Pipeline identity** | Who does the pipeline act with when accessing repository, registry, cloud | The personal account of the person who triggered it | 5 |
| **Federated credential** | Short-term credential issued immediately for execution, through trust between the CI platform and the target; no secret is stored | Static token with a long lifetime | 5 |
| **Static credential** | Long-term secret stored on the platform (API key, token, password). Requires rotation | — | 5, 6 |
| **Least privilege** | The lowest level of access that fulfills the stage delivery | "Read access on everything" | 5 |
| **Sensitive data** | Value that the pipeline stores and whose leak gives access to something (token, key, cluster credential). It's described by what it is and who can read it | The name of the variable or secret that holds it — this is the mechanism | 6 |
| **Execution budget** | Limit on how much the pipeline can consume (minutes, credits, own machine) and the rule for saving resources | The number of minutes in the platform plan — this is the platform’s value | 7 |
| **Maximum time** | Acceptable duration of an execution, above which it is interrupted or becomes an alert | Timeout of an isolated command | 7 |
| **Concurrency** | Rule for simultaneous executions: how many can run at the same time and what happens to the previous one | Stage parallelism within an execution | 7 |
| **Delivery criteria** | Verifiable fact outside the CI platform that proves the pipeline delivered | "The job turned green" | 8 |
