# northstar-health-intake-api
# NorthStar Health Intake API (`northstar-health-intake-api`)

Serverless Laravel 13 backend API for NorthStar Health intake and triage workflows, built on PHP 8.4 and deployed to AWS Lambda via **Bref**, **Serverless Framework v3** (`serverless@3`), and **GitHub Actions**.

## Architecture & Design

Requests enter through **Amazon API Gateway** in `us-east-2` and are routed to the `laravel-dev-web` AWS Lambda function running Laravel on Bref's PHP runtime, alongside a dedicated `laravel-dev-artisan` Lambda function for remote Artisan commands. Deployments are automated via `.github/workflows/deploy.yml` on pushes to `main`, authenticated with `SERVERLESS_ACCESS_KEY` and AWS IAM credentials for `northstar-github-deploy-dev` (`493131385668`), targeting `us-east-2` to comply with AWS Organizations Service Control Policy `p-7heom97e` (`o-hhn47f1zis`).

```mermaid
flowchart LR
    Client["Client / curl / Tests"] --> APIGW["Amazon API Gateway<br/>(us-east-2)"]
    APIGW --> WebFn["Lambda: laravel-dev-web<br/>(Laravel 13 + PHP 8.4 + Bref)"]
    WebFn --> Routes["API Routes<br/>/api/health & /api/intake/triage"]

    ArtisanFn["Lambda: laravel-dev-artisan<br/>(Remote Artisan Runner)"] -.->|Invoked on demand| LaravelApp["Laravel Application & Validation"]
    WebFn --> LaravelApp

    GitHub["GitHub Actions<br/>(.github/workflows/deploy.yml)"] -->|Push to main<br/>SERVERLESS_ACCESS_KEY + IAM| SLS["npx serverless@3 deploy<br/>--stage dev --region us-east-2"]
    SLS --> CFN["AWS CloudFormation<br/>Stack: laravel-dev (us-east-2)"]
    CFN --> APIGW
    CFN --> WebFn
    CFN --> ArtisanFn

    SCP["AWS Organizations SCP p-7heom97e<br/>(Allows us-east-2; blocks us-east-1,<br/>us-west-2, ca-central-1)"] -.->|Enforces region boundary| CFN
```
Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    participant Dev as Developer / Codespaces
    participant GH as GitHub Actions (main)
    participant AWS as AWS CloudFormation & Lambda (us-east-2)
    participant Client as API Consumer

    Dev->>GH: Push commit to main
    GH->>AWS: Run serverless@3 deploy (--stage dev, us-east-2)
    AWS-->>GH: Stack laravel-dev deployed + API Gateway URL

    Client->>AWS: GET /api/health
    AWS-->>Client: HTTP 200 (application/json, PHP 8.4)

    Client->>AWS: POST /api/intake/triage ({"urgent": true})
    AWS-->>Client: HTTP 422 (Laravel validation response)

    Dev->>AWS: npx serverless@3 remove --stage dev --region us-east-2
    AWS-->>Dev: Stack laravel-dev removed
```
Key Project Components
Application Layer: Laravel (v13.48.0) running on PHP 8.4.29, exposing /api/health and /api/intake/triage (plus the default root route).

Serverless Runtime: Configured in northstar-health-intake-api/serverless.yml using Serverless Framework v3 (serverless@3) and the Bref plugin, defining laravel-dev-web and laravel-dev-artisan.

CI/CD Pipeline: .github/workflows/deploy.yml runs tests and deploys to us-east-2 using SERVERLESS_ACCESS_KEY and AWS credentials for arn:aws:iam::493131385668:user/northstar-github-deploy-dev.

Region Governance: Service Control Policy p-7heom97e restricts CloudFormation operations in this account to us-east-2 while denying ca-central-1, us-east-1, and us-west-2.

Deployment & Verification
Configure deployment region (us-east-2): Ensure region: us-east-2 is set in northstar-health-intake-api/serverless.yml and aws-region: us-east-2 is set in .github/workflows/deploy.yml.

Deploy via GitHub Actions or CLI: Push to main to trigger test-and-deploy, or run from northstar-health-intake-api:

Bash
npx serverless@3 deploy --stage dev --region us-east-2
Verify endpoints (replace <API_URL> with the execute-api.us-east-2.amazonaws.com endpoint output):

Bash
curl -i "<API_URL>/api/health"

curl -i -X POST "<API_URL>/api/intake/triage" \
  -H "Content-Type: application/json" \
  -d '{"urgent": true}'
Cleanup
Tear down the laravel-dev stack and remove AWS resources in us-east-2 when finished:

Bash
cd northstar-health-intake-api
npx serverless@3 remove --stage dev --region us-east-2
