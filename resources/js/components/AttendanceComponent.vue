<template>
  <div class="container">
    <div class="row justify-content-center">
      <div v-if="!retrieved" class="col-md-11">
        <div class="row">
          <div class="col-md-4">
            <div class="border-0 card shadow">
              <div class="card-body">
                <div class="row justify-content-center">
                  <div class="col-md-12">
                    <p class="mb-0 text-black-50 text-center mt-2 text-xxs">Align the QR Code within the <br />reader to
                      scan</p>
                  </div>
                  <div class="col-md-6">
                    <center>
                      <img width="80%" class="m-3" src="/images/qr-code-scan.png">
                    </center>
                  </div>
                </div>
                <div class="row" style="border-top: 2px dashed #dee2e6;">
                  <div class="col-md-12">
                    <p class="mb-0 text-black-50 text-center mt-2 text-xxs">Or enter your code below</p>
                    <el-input id="qrcode_value" placeholder="Your code" class="mt-2 eme" @change="submit(false)"
                      v-model="input" :autofocus="true" :clearable="true">
                      <template style="cursor: pointer" type="primary" plain slot="append"
                        @click="submit(false)">Validate</template>
                    </el-input>
                    <p v-if="error" class="text-danger">{{ error }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-8">
            <div class="border-0  card shadow mb-5">
              <div class="card-body">
                <template v-for="(item, index) in count">
                  <div class="table-responsive">
                    <table class="attendance-table text-center">

                      <thead>
                        <tr class="text-uppercase" :style="`background-color: ${item.ticket_color}; color: white`">
                          <th colspan="6" class="venue-header">
                            <b>{{ venue }}</b>
                            <br>
                            <b>{{ item.event_date }}</b>
                          </th>
                        </tr>

                        <tr>
                          <th>Local Church</th>
                          <th>Member<br><small>Present / Booked</small></th>
                          <th>Guest<br><small>Present / Booked</small></th>
                          <th>Cross-Venue</th>
                          <th>Total Present</th>
                          <th>Remaining</th>
                        </tr>
                      </thead>

                      <tbody>
                        <tr v-for="lc in item.count" :key="lc.local_church">

                          <td>{{ lc.local_church }}</td>

                          <td>
                            {{ lc.count.member.attended }} /
                            {{ lc.count.member.total }}
                          </td>

                          <td>
                            {{ lc.count.guest.attended }} /
                            {{ lc.count.guest.total }}
                          </td>

                          <td class="cross-venue">
                            {{ lc.count.member.cross_venue_attended +
                              lc.count.guest.cross_venue_attended }}
                          </td>

                          <td class="present">
                            {{ lc.count.member.attended +
                              lc.count.guest.attended +
                              lc.count.member.cross_venue_attended +
                              lc.count.guest.cross_venue_attended }}
                          </td>

                          <td>
                            {{ Math.max(0, lc.count.member.total - lc.count.member.attended) +
                              Math.max(0, lc.count.guest.total - lc.count.guest.attended) }}
                          </td>

                        </tr>

                        <tr class="total-row">
                          <td>TOTAL</td>

                          <td>
                            {{ totals.member.attended }} /
                            {{ totals.member.total }}
                          </td>

                          <td>
                            {{ totals.guest.attended }} /
                            {{ totals.guest.total }}
                          </td>

                          <td class="cross-venue">
                            {{ totals.member.cross_venue_attended +
                              totals.guest.cross_venue_attended }}
                          </td>

                          <td class="present">
                            {{ totals.member.attended +
                              totals.guest.attended +
                              totals.member.cross_venue_attended +
                              totals.guest.cross_venue_attended }}
                          </td>

                          <td>
                            {{ Math.max(0, totals.member.total - totals.member.attended) +
                              Math.max(0, totals.guest.total - totals.guest.attended) }}
                          </td>
                        </tr>
                      </tbody>

                    </table>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div v-else class="col-md-5">
        <div class="border-0 card shadow mb-3">
          <div class="card-body">
            <div class="row text-center">
              <div class="col-md-12">
                <div class="row mb-3 pt-4">
                  <div class="col-md-12">
                    <h4 class="text-lg mb-0 font-bold d-block text-uppercase">{{ retrieved.delegate.firstname }} {{
                      retrieved.delegate.lastname }}</h4>
                  </div>

                  <div class="col-md-12">
                    <span class="text-description d-block">{{ retrieved.delegate.local_church }}, {{
                      retrieved.delegate.country }}</span>
                    <small class="text-uppercase font-bold d-block">{{ retrieved.delegate.registration_type }}</small>
                  </div>
                </div>
              </div>
              <div class="col-md-12">
                <barcode-component :uuid="retrieved.delegate.uuid" />
              </div>
              <div class="col-md-12 mb-3">
                <small class="text-description d-block mb-2 text-uppercase">BOOKED DATES - {{
                  retrieved.delegate.attending_option }}</small>
                <el-tag v-for="(date, index) in retrieved.booked_dates" :key="index" class="mx-2 mb-3">{{ date
                  }}</el-tag>
              </div>
              <div class="col-md-12 mb-3">
                <small class="text-description d-block mb-2 text-uppercase">BOOKED VENUE TODAY</small>
                <h5 class="d-block mb-0 text-uppercase">{{ retrieved.booking_today.venue }}</h5>
              </div>
              <div class="col-md-12 pt-3">
                <small class="text-description d-block mb-2">ATTENDANCE STATUS (TODAY)</small>
                <h5 class="text-success" v-if="retrieved.attended">PRESENT</h5>
                <h5 class="text-danger" v-else>NOT YET PRESENT</h5>
              </div>
            </div>
          </div>
        </div>

        <el-button id="btn-continue" :autofocus="true" type="primary" @click="attendance()">{{ retrieved.attended ?
          'Continue'
          : 'MARK AS PRESENT' }}</el-button>
      </div>
    </div>


    <el-dialog :visible.sync="dialogVisible" width="350px" :show-close="false">
      <span slot="title">
        <!--  -->
        <h5 class="text-success text-center mt-4"> <i class="el-icon-success"></i> Attendance Confirmed!</h5>

        <label class="px-4 text-black-50 text-center">Congratulations! Your attendance is now confirmed. For your
          convenience, please screenshot this confirmation and present as your gate pass. </label>
      </span>
      <span>
        <div class="row">
          <div class="col-md-12" v-if="retrieved">
            <table class="border text-center w-full" style="width: 100%">
              <tr class="border">
                <td class="px-2 py-1"><i class="el-icon-user"></i></td>
                <td class="px-2 py-1 text-start" width="100px">Name</td>
                <td class="px-2 py-1 text-start">{{ retrieved.delegate.firstname }} {{ retrieved.delegate.lastname }}
                </td>
              </tr>
              <tr class="border">
                <td class="px-2 py-1"><i class="el-icon-date"></i></td>
                <td class="px-2 py-1 text-start">Date</td>
                <td class="px-2 py-1 text-start">{{ appDate }}</td>
              </tr>
              <tr class="border">
                <td class="px-2 py-1"><i class="el-icon-place"></i></td>
                <td class="px-2 py-1 text-start">Local Church</td>
                <td class="px-2 py-1 text-start">{{ retrieved.delegate.local_church }}, {{ retrieved.delegate.country }}
                </td>
              </tr>
            </table>
          </div>
        </div>
      </span>
      <span slot="footer" class="dialog-footer">
        <el-button type="primary" id="btn-confirm" @click="reload()">OK</el-button>
      </span>
    </el-dialog>
  </div>
</template>

<script>
export default {
  props: {
    count: {
      required: true,
      type: Array
    },
    event: {
      required: true
    },
    allowed: {
      required: true,
      type: String
    },
    venue: {
      required: true,
      type: String
    }
  },
  data() {
    return {
      appDate: null,
      input: '',
      loading: false,
      error: null,
      retrieved: null,
      dialogVisible: false,
      confirmDialogOpen: false, // NEW
      totals: {
        member: {
          total: 0,
          attended: 0,
          cross_venue_attended: 0
        },
        guest: {
          total: 0,
          attended: 0,
          cross_venue_attended: 0
        }
      }
    }
  },
  watch: {
    input(val) {
      if (val.length >= 9) {
        this.submit(false);
      }
    },
    dialogVisible(val) {
      if (val) {
        this.autoFocus();
      }
    }
  },
  mounted() {
    var today = new Date();
    var dd = String(today.getDate()).padStart(2, '0');
    var mm = String(today.getMonth() + 1).padStart(2, '0'); //January is 0!
    var yyyy = today.getFullYear();

    today = mm + '/' + dd + '/' + yyyy;

    this.appDate = today;

    this.count[0].count.forEach(item => {
      ['member', 'guest'].forEach(type => {
        this.totals[type].total += Number(item.count[type].total);
        this.totals[type].attended += Number(item.count[type].attended);
        this.totals[type].cross_venue_attended += Number(
          item.count[type].cross_venue_attended
        );
      });
    });
  },
  methods: {
    async submit(confirmVenueMismatch = false) {

      // Prevent duplicate API requests or confirmation prompts.
      if (this.loading || this.confirmDialogOpen) {
        return;
      }

      this.error = null;
      this.loading = true;
      this.retrieved = null;

      if (this.input) {
        await axios.get(`/attendance/${this.event.id}/${this.input}`, {
          params: {
            allowed: this.allowed,
            venue: this.venue,
            confirm_venue_mismatch: confirmVenueMismatch
          }
        })
          .then(async (response) => {

            if (response.data.confirmation_required) {
              this.loading = false;
              this.confirmDialogOpen = true;

              this.$confirm(response.data.message, 'Warning', {
                customClass: 'prompt-message',
                confirmButtonText: 'Yes',
                cancelButtonText: 'Cancel',
                type: 'warning'
              }).then(async () => {

                this.confirmDialogOpen = false;

                await this.submit(true);

              }).catch(() => {

                // Cancel: close prompt without submitting again.
                this.confirmDialogOpen = false;

              });

              return;
            }

            this.loading = false;
            this.retrieved = response.data;

            setTimeout(() => {
              document.getElementById('btn-continue')?.focus();
            }, 500);

          })
          .catch((error) => {
            this.loading = false;
            this.error = error.response?.data?.error || 'Something went wrong.';
          });

      } else {
        this.loading = false;
      }
    },
    async attendance() {
      if (!this.retrieved.attended) {
        await axios.post(`/attendance/${this.event.id}`, {
          details: this.retrieved.delegate,
          venue: this.venue
        })
          .then(async (response) => {
            this.dialogVisible = true
          });
      } else {
        this.dialogVisible = true
      }
    },
    isMobile() {
      if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
        return true
      } else {
        return false
      }
    },
    reload() {
      this.retrieved = null
      this.dialogVisible = false
      this.input = ''
      setTimeout(() => document.getElementById("qrcode_value").focus(), 500);
    },
    autoFocus() {
      setTimeout(() => document.getElementById('btn-confirm').focus(), 500);
    }
  }
}
</script>

<style>
.attendance-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  font-size: 14px;
}

.attendance-table th,
.attendance-table td {
  border: 1px solid #dee2e6;
  padding: 10px 5px;
  vertical-align: middle;
}

.attendance-table th {
  background-color: #f8f9fa;
  font-weight: 600;
}

.attendance-table .venue-header {
  background-color: #63369a;
  color: white;
  font-size: 20px;
  padding: 15px;
}

.attendance-table .venue-header b:last-child {
  font-size: 16px;
}

.attendance-table .cross-venue {
  color: #d69e18;
  font-weight: 600;
}

.attendance-table .present {
  color: #198754;
  font-weight: 600;
}

.attendance-table .total-row {
  font-weight: bold;
  background-color: #f8f9fa;
}

@media (max-width: 768px) {
  .attendance-table {
    min-width: 650px;
  }
}
</style>