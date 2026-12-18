# Razzie Awards API Challenge Requirements

## Challenge specification

Develop a RESTful API that allows users to read the list of nominees and winners in the Golden Raspberry Awards' Worst Picture category.

## System requirements

Read the movie CSV file and insert its data into a database when the application starts.

## API requirements

Return the producer with the longest interval between two consecutive awards and the producer who received two awards in the shortest interval, following the response format below.

## Nonfunctional requirements

1. Implement the RESTful web service at level 2 of the Richardson Maturity Model.
2. Implement integration tests only. They must ensure that the returned data matches the data supplied in the challenge.
3. Use an in-memory database with an embedded DBMS, such as H2 or SQLite. No external database installation must be necessary.
4. Include a README with instructions for running the project and the integration tests.
5. Make the source code available in a Git repository, such as GitHub, GitLab, or Bitbucket.

## LLMs, agents, and skills (artificial intelligence)

1. Use of artificial intelligence tools is mandatory for this role and will be evaluated.
2. Include a record of interactions with the agent in the repository. This may take the form of logs, a list of prompts or skills used, or an interaction history.
3. Code quality and performance will be evaluated using the same criteria as a traditional code review.

**Important:** Other datasets with different scenarios will be used during evaluation. Results must be accurate regardless of the input data.

## API response format

### Award intervals

```json
{
  "min": [
    {"producer": "Producer 1", "interval": 1, "previousWin": 2008, "followingWin": 2009},
    {"producer": "Producer 2", "interval": 1, "previousWin": 2018, "followingWin": 2019}
  ],
  "max": [
    {"producer": "Producer 1", "interval": 99, "previousWin": 1900, "followingWin": 1999},
    {"producer": "Producer 2", "interval": 99, "previousWin": 2000, "followingWin": 2099}
  ]
}
```

The values above illustrate the required shape; they are not results calculated from the supplied CSV.
