import { DriverTraining } from "@/types";
import { Driver } from "@/types";

interface TrainingScheduleResponse extends DriverTraining {}
interface TrainingUpdateResponse extends DriverTraining {}

interface CompetencyAssessmentResponse {
  driver_id: number;
  overall_assessment: string;
  skill_gaps: string[];
  recommendations: string;
}

interface TrainingEffectivenessAnalysisResponse {
  total_trainings_completed: number;
  expiring_soon_count: number;
  effectiveness_score: number;
  correlation_data: Array<{ month: string; trainings: number; incidents_post_training: number }>;
}

export class TrainingManagementApiService {
  private static instance: TrainingManagementApiService;
  private baseUrl = '/api/transport/training';

  static getInstance(): TrainingManagementApiService {
    if (!TrainingManagementApiService.instance) {
      TrainingManagementApiService.instance = new TrainingManagementApiService();
    }
    return TrainingManagementApiService.instance;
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
   * Get all driver training records, optionally filtered by driver.
   */
  async getAllTrainings(driverId?: number): Promise<DriverTraining[]> {
    const url = driverId ? `${this.baseUrl}?driver_id=${driverId}` : this.baseUrl;
    return this.fetchApi<DriverTraining[]>(url);
  }

  /**
   * Schedule a new driver training.
   */
  async scheduleTraining(data: Omit<DriverTraining, 'id' | 'created_at' | 'updated_at' | 'deleted_at' | 'driver'>): Promise<TrainingScheduleResponse> {
    return this.fetchApi<TrainingScheduleResponse>(this.baseUrl, {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  /**
   * Get a single training record by ID.
   */
  async getTrainingById(id: string): Promise<DriverTraining> {
    return this.fetchApi<DriverTraining>(`${this.baseUrl}/${id}`);
  }

  /**
   * Update an existing training record.
   */
  async updateTraining(id: string, data: Partial<Omit<DriverTraining, 'id' | 'created_at' | 'updated_at' | 'deleted_at' | 'driver'>>): Promise<TrainingUpdateResponse> {
    return this.fetchApi<TrainingUpdateResponse>(`${this.baseUrl}/${id}`, {
      method: 'PUT',
      body: JSON.stringify(data),
    });
  }

  /**
   * Delete a training record.
   */
  async deleteTraining(id: string): Promise<{ message: string }> {
    return this.fetchApi<{ message: string }>(`${this.baseUrl}/${id}`, {
      method: 'DELETE',
    });
  }

  /**
   * Get expiring certifications.
   */
  async getExpiringCertifications(days: number = 60): Promise<DriverTraining[]> {
    return this.fetchApi<DriverTraining[]>(`${this.baseUrl}/expiring-certifications?days=${days}`);
  }

  /**
   * Assess driver competency.
   */
  async assessCompetency(driverId: number): Promise<CompetencyAssessmentResponse> {
    return this.fetchApi<CompetencyAssessmentResponse>(`${this.baseUrl}/assess-competency/${driverId}`);
  }

  /**
   * Analyze training effectiveness.
   */
  async analyzeEffectiveness(trainingType?: string): Promise<TrainingEffectivenessAnalysisResponse> {
    const url = trainingType ? `${this.baseUrl}/analyze-effectiveness?training_type=${trainingType}` : `${this.baseUrl}/analyze-effectiveness`;
    return this.fetchApi<TrainingEffectivenessAnalysisResponse>(url);
  }

  private getCsrfToken(): string {
    const tokenElement = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return tokenElement ? tokenElement.content : '';
  }
}

export const trainingManagementApiService = TrainingManagementApiService.getInstance();
