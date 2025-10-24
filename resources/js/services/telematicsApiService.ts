import { TelematicsData, Vehicle, Driver } from "@/types";

interface TelematicsDataResponse extends TelematicsData {}
interface TelematicsDataListResponse { data: TelematicsData[]; links: any; meta: any; }

interface TelematicsFetchProcessResult {
  message: string;
  result: {
    processed_count: number;
    skipped_count: number;
    errors: string[];
    total_received: number;
  };
}

interface TelematicsAnalysisResult {
  vehicle_id: number;
  total_distance_km: number;
  total_driving_time_hours: number;
  average_speed_kph: number;
  harsh_braking_events: number;
  overspeed_events: number;
  idle_time_minutes: number;
  estimated_fuel_consumed_liters: number;
  fuel_efficiency_km_l: number;
}

export class TelematicsApiService {
  private static instance: TelematicsApiService;
  private baseUrl = '/api/transport/telematics';

  static getInstance(): TelematicsApiService {
    if (!TelematicsApiService.instance) {
      TelematicsApiService.instance = new TelematicsApiService();
    }
    return TelematicsApiService.instance;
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
   * Fetch and process telematics data for a specific vehicle.
   */
  async fetchData(vehicleId: number, params?: { start_date?: string; end_date?: string; driver_id?: number }): Promise<TelematicsFetchProcessResult> {
    const query = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetchApi<TelematicsFetchProcessResult>(`${this.baseUrl}/${vehicleId}/fetch-data?${query}`, {
      method: 'POST',
    });
  }

  /**
   * Get processed telematics data for a vehicle.
   */
  async getProcessedData(vehicleId: number, params?: { start_date?: string; end_date?: string; event_type?: string; limit?: number }): Promise<TelematicsDataListResponse> {
    const query = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetchApi<TelematicsDataListResponse>(`${this.baseUrl}/${vehicleId}/data?${query}`);
  }

  /**
   * Analyze telematics data for a vehicle.
   */
  async analyzeData(vehicleId: number, params?: { start_date?: string; end_date?: string }): Promise<TelematicsAnalysisResult> {
    const query = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetchApi<TelematicsAnalysisResult>(`${this.baseUrl}/${vehicleId}/analysis?${query}`);
  }

  private getCsrfToken(): string {
    const tokenElement = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return tokenElement ? tokenElement.content : '';
  }
}

export const telematicsApiService = TelematicsApiService.getInstance();
