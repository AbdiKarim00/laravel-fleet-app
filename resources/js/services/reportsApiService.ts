// Define Report interface locally since it's not exported from @/types
export interface Report {
  id: string;
  name: string;
  type: string;
  format: string;
  created_at: string;
  file_path?: string;
}

interface ReportGenerationRequest {
  type: string;
  format: 'pdf' | 'excel' | 'csv';
  period?: string;
  filters?: { [key: string]: any };
}

interface ReportGenerationResponse {
  report: Report;
  data: any;
  file_path: string;
}

export interface ReportTemplate {
  id: string;
  name: string;
  description: string;
  category: string;
  parameters: string[];
}

export class ReportsApiService {
  private static instance: ReportsApiService;
  private baseUrl = '/api/reports';

  static getInstance(): ReportsApiService {
    if (!ReportsApiService.instance) {
      ReportsApiService.instance = new ReportsApiService();
    }
    return ReportsApiService.instance;
  }

  private async fetchApi<T>(url: string, options?: RequestInit): Promise<T> {
    const response = await fetch(url, {
      ...options,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': this.getCsrfToken(),
        ...(options?.headers || {}),
      },
      credentials: 'same-origin',
    });

    if (!response.ok) {
      const errorData = await response.json();
      throw new Error(errorData.message || `API request failed with status ${response.status}`);
    }
    return response.json();
  }

  /**
   * Generate a new report.
   */
  async generateReport(data: ReportGenerationRequest): Promise<ReportGenerationResponse> {
    return this.fetchApi<ReportGenerationResponse>(`${this.baseUrl}/generate`, {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  /**
   * Get a list of available report templates.
   */
  async getReportTemplates(): Promise<ReportTemplate[]> {
    return this.fetchApi<ReportTemplate[]>(`${this.baseUrl}/templates`);
  }

  /**
   * Get a list of generated reports.
   */
  async getGeneratedReports(params?: { type?: string; status?: string; start_date?: string; end_date?: string; per_page?: number }): Promise<{ data: Report[]; links: any; meta: any }> {
    const query = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetchApi<{ data: Report[]; links: any; meta: any }>(`${this.baseUrl}?${query}`);
  }

  private getCsrfToken(): string {
    const tokenElement = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return tokenElement ? tokenElement.content : '';
  }
}

export const reportsApiService = ReportsApiService.getInstance();
