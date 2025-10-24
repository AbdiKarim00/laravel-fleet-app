import { EmergencyIncident } from "@/components/sap/EmergencyResponseWidget";

interface IncidentReportResponse {
  status: string;
  incident_id: string;
}

interface IncidentUpdateResponse extends EmergencyIncident {}

export class EmergencyResponseApiService {
  private static instance: EmergencyResponseApiService;
  private baseUrl = '/api/transport/emergency-response';

  static getInstance(): EmergencyResponseApiService {
    if (!EmergencyResponseApiService.instance) {
      EmergencyResponseApiService.instance = new EmergencyResponseApiService();
    }
    return EmergencyResponseApiService.instance;
  }

  private async fetchApi<T>(url: string, options?: RequestInit): Promise<T> {
    const response = await fetch(url, {
      ...options,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': this.getCsrfToken(), // Ensure CSRF token is sent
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
   * Get all emergency incidents.
   */
  async getAllIncidents(): Promise<EmergencyIncident[]> {
    return this.fetchApi<EmergencyIncident[]>(this.baseUrl);
  }

  /**
   * Report a new incident.
   */
  async reportIncident(data: Omit<EmergencyIncident, 'id' | 'status' | 'reportedAt' | 'contactPerson' | 'contactNumber'>): Promise<IncidentReportResponse> {
    return this.fetchApi<IncidentReportResponse>(this.baseUrl, {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  /**
   * Get a single incident by ID.
   */
  async getIncidentById(id: string): Promise<EmergencyIncident> {
    return this.fetchApi<EmergencyIncident>(`${this.baseUrl}/${id}`);
  }

  /**
   * Update an existing incident.
   */
  async updateIncident(id: string, data: Partial<EmergencyIncident>): Promise<IncidentUpdateResponse> {
    return this.fetchApi<IncidentUpdateResponse>(`${this.baseUrl}/${id}`, {
      method: 'PUT',
      body: JSON.stringify(data),
    });
  }

  /**
   * Delete an incident.
   */
  async deleteIncident(id: string): Promise<{ message: string }> {
    return this.fetchApi<{ message: string }>(`${this.baseUrl}/${id}`, {
      method: 'DELETE',
    });
  }

  /**
   * Generate an emergency alert.
   */
  async generateAlert(type: string, details: any): Promise<{ success: boolean; message: string }> {
    return this.fetchApi<{ success: boolean; message: string }>(`${this.baseUrl}/alert`, {
      method: 'POST',
      body: JSON.stringify({ type, details }),
    });
  }

  /**
   * Suggest alternative vehicles or drivers for an incident.
   */
  async suggestAlternatives(incidentDetails: any): Promise<any[]> {
    return this.fetchApi<any[]>(`${this.baseUrl}/suggest-alternatives`, {
      method: 'POST',
      body: JSON.stringify({ incident_details: incidentDetails }),
    });
  }

  private getCsrfToken(): string {
    const tokenElement = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return tokenElement ? tokenElement.content : '';
  }
}

export const emergencyResponseApiService = EmergencyResponseApiService.getInstance();
