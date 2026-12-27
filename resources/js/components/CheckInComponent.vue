```vue
<template>
    <div>
        <div v-if="!validated && event.banner_file_name" class="row justify-content-center">
            <div class="col-md-3">
                <img width="100%" class="mb-3 rounded shadow" :src="`/images/banners/${event.banner_file_name}`">
            </div>
        </div>

        <div v-if="validated" class="row justify-content-center mb-4">
            <div class="col-md-4">
                <h3>My Bookings</h3>

                <el-alert class="mb-3 booking-welcome" type="info" :closable="false" show-icon>
                    <template slot="title">
                        <strong>Welcome, {{ retrieved.details.firstname }}!</strong>
                    </template>

                    <div class="welcome-description">
                        Please review your bookings and select your intended attendance venue to complete check-in.
                    </div>
                </el-alert>

                <el-card shadow="always" class="mb-3 pb-0"
                    :style="!date.is_happening && date.attendance_status === 'Pending' ? 'opacity: 0.5;' : ''"
                    v-for="date in retrieved.details.bookings" :key="date.id">
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                        <div>
                            <!-- Event Date -->
                            <div class="booking-date">
                                <i class="el-icon-date"></i>
                                <span>{{ date.slot.event_date }}</span>
                            </div>

                            <!-- Booking Information -->
                            <div class="booking-details">
                                <div class="booking-info">
                                    <i class="el-icon-location-outline booking-icon"></i>
                                    <div>
                                        <div class="booking-label">Venue Booked</div>
                                        <div class="booking-value">
                                            {{ date.venue || 'Not specified' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="booking-info">
                                    <i class="el-icon-office-building booking-icon"></i>
                                    <div>
                                        <div class="booking-label">Local Church</div>
                                        <div class="booking-value">
                                            {{ date.local_church || 'Not specified' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Check-in Section -->
                        <div v-if="date.status === 'Confirmed' && date.attendance_status === 'Pending' && date.is_happening == true"
                            class="check-in-section">
                            <small class="check-in-label">
                                <i class="el-icon-info"></i>
                                <template v-if="date.venue === 'Calamba Tent'">
                                    You may select the venue where you intend to attend.
                                </template>
                                <template v-else>
                                    Cross-venue check-in is not allowed. Please attend your originally booked venue.
                                </template>
                            </small>

                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <el-select v-model="date.venueAttended" placeholder="Select Venue" size="mini"
                                    style="width: 160px;" :disabled="date.venue !== 'Calamba Tent'">
                                    <el-option v-for="(venue, index) in venues" :key="index" :label="venue.venue"
                                        :value="venue.venue"></el-option>
                                </el-select>

                                <el-button @click="check_in(date.id, date.venueAttended)" size="mini" type="success"
                                    :disabled="!date.venueAttended">
                                    Check in!
                                </el-button>
                            </div>
                        </div>

                        <!-- View Pass -->
                        <el-button v-else-if="date.attendance_status != 'Pending'" size="mini" type="primary" plain
                            @click="viewPass(date.attendance.id)">
                            View Pass
                        </el-button>
                    </div>
                </el-card>
            </div>
        </div>

        <div v-else class="row justify-content-center mb-4">
            <div class="col-md-3">
                <el-card shadow="always" class="mb-3 pb-0" :style="`border-top: 10px solid ${event.border_color}`">
                    <h3>Online Check In</h3>
                    <p class="mt-2 c-booking-subheader">
                        Type in your details to check in.
                    </p>

                    <el-form :model="ruleForm" :rules="rules" ref="ruleForm" label-width="160px">
                        <div class="row mb-1">
                            <div class="col-md-12">
                                <el-form-item label="Last Name" prop="lastName" required :error="fieldErrors">
                                    <el-input :disabled="disabled" v-model="ruleForm.lastName"></el-input>
                                </el-form-item>
                            </div>
                        </div>

                        <div class="row mb-1">
                            <div class="col-md-12">
                                <el-form-item label="Local Church" prop="localChurch" required :error="fieldErrors">
                                    <el-select :disabled="disabled" v-model="ruleForm.localChurch" placeholder="Choose">
                                        <el-option v-for="(value, local_church) in assignments" :key="local_church"
                                            :label="local_church" :value="local_church"></el-option>
                                    </el-select>
                                </el-form-item>
                            </div>
                        </div>

                        <div class="row mb-1">
                            <div class="col-md-12">
                                <el-form-item class="transform-uppercase rm-margin" label="LAMP ID"
                                    prop="referenceNumber" required :error="fieldErrors">
                                    <small class="text-black-50 text-sm">
                                        Members may only check in.
                                    </small>

                                    <el-input :disabled="disabled" v-model="ruleForm.referenceNumber"></el-input>
                                </el-form-item>
                            </div>
                        </div>

                        <div v-if="error" class="row">
                            <div class="col-md-12">
                                <div style="color: #F56C6C; font-size: 12px;">
                                    {{ error }}
                                </div>
                            </div>
                        </div>
                    </el-form>
                </el-card>

                <div class="row">
                    <div class="col-md-12" :style="`--theme-color: ${themeColor}`">
                        <el-button :loading="isLoading" :autofocus="true" type="theme" class="el-button--theme"
                            @click="validateDelegate('ruleForm')" :disabled="disabled">
                            Continue
                        </el-button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        loc: {
            type: String,
            default: false,
        },
        event: {
            required: false
        },
        venues: {
            required: true
        }
    },

    data() {
        return {
            themeColor: this.event.border_color,

            ruleForm: {
                lastName: '',
                localChurch: '',
                referenceNumber: ''
            },

            disabled: false,

            rules: {
                lastName: [
                    {
                        required: true,
                        message: 'Please input Last Name',
                        trigger: ['blur', 'change']
                    }
                ],

                localChurch: [
                    {
                        required: true,
                        message: 'Please select Local Church',
                        trigger: 'change'
                    }
                ],

                referenceNumber: [
                    {
                        required: true,
                        message: 'Please input Reference Number',
                        trigger: ['blur', 'change']
                    }
                ],
            },

            validated: false,
            error: null,
            isLoading: false,
            fieldErrors: null,

            retrieved: {
                slots: [],
                uuid: null,
                details: {},
                can_book_days: null
            },

            assignments: window.env.cluster_groups,
        }
    },

    methods: {
        validateDelegate(formName) {
            this.validated = false;

            this.retrieved = {
                slots: [],
                uuid: null,
                details: {}
            };

            this.$refs[formName].validate(async (valid) => {
                if (valid) {
                    const loading = this.$loading({
                        lock: true,
                        text: 'Loading',
                        background: 'rgba(0, 0, 0, 0.7)'
                    });

                    this.fieldErrors = null;
                    this.error = null;

                    axios.get(`/${this.event.slug}/check-in/validate`, {
                        params: this.ruleForm
                    })
                        .then((response) => {
                            loading.close();

                            this.validated = true;

                            var data = response.data;

                            this.retrieved = {
                                slots: data.slots,
                                uuid: data.delegate.uuid,
                                details: {
                                    ...data.delegate,
                                    bookings: data.delegate.bookings.map(booking => ({
                                        ...booking,
                                        venueAttended: booking.venue
                                    }))
                                },
                                can_book_days: data.delegate.can_book_days
                            };
                        })
                        .catch((error) => {
                            loading.close();

                            this.error = error.response?.data?.error || 'Something went wrong.';
                            this.fieldErrors = '    ';
                        });
                }
            });
        },

        check_in(id, venueAttended) {
            if (!venueAttended) {
                this.$message.warning('Please select Venue Attended.');
                return;
            }

            this.$confirm(
                `Are you sure you want to continue?`,
                'Warning',
                {
                    customClass: 'prompt-message',
                    confirmButtonText: 'Yes',
                    cancelButtonText: 'Cancel',
                    type: 'warning'
                }
            ).then(async () => {
                const loading = this.$loading({
                    lock: true,
                    text: 'Loading',
                    background: 'rgba(0, 0, 0, 0.7)'
                });

                try {
                    const response = await axios.post(
                        `/${this.event.slug}/check-in/${this.retrieved.details.id}/edit`,
                        {
                            booking: id,
                            loc: this.loc,
                            venue_attended: venueAttended
                        }
                    );

                    var data = response.data[response.data.length - 1];

                    loading.close();

                    window.location.href = `/${this.event.slug}/check-in/passes?id=${data.id}`;

                } catch (error) {
                    loading.close();

                    this.$message.error(
                        error.response?.data?.error || 'Something went wrong.'
                    );
                }
            }).catch(() => {
                // User cancelled the confirmation dialog.
            });
        },

        viewPass(id) {
            window.open(
                `/${this.event.slug}/check-in/passes?id=${id}`,
                "mywindow",
                "menubar=1,resizable=1,width=800,height=800"
            );
        }
    }
}
</script>

<style scoped>
/* Theme Buttons */
.el-button--theme {
    color: #FFF !important;
    background-color: var(--theme-color) !important;
    border-color: var(--theme-color) !important;
}

.el-link.el-link--theme:hover {
    color: var(--theme-color) !important;
}

.el-link.el-link--theme {
    color: var(--theme-color) !important;
    text-decoration: none !important;
}

/* Welcome Alert */
.booking-welcome {
    background-color: #f0f7f1 !important;
    border: 1px solid #dcebdd !important;
    border-radius: 8px;
    padding: 14px 16px;
}

/* Welcome Title */
.booking-welcome /deep/ .el-alert__title {
    color: #397447 !important;
    font-size: 15px !important;
    font-weight: 600 !important;
}

/* Info Icon */
.booking-welcome /deep/ .el-alert__icon {
    color: #5b9b68 !important;
}

/* Alert Content */
.booking-welcome /deep/ .el-alert__description {
    color: #52765a !important;
}

.welcome-description {
    font-size: 13px;
    line-height: 1.5;
    margin-top: 5px;
    color: #52765a !important;
}

/* Booking Details */
.booking-details {
    display: block;
    width: fit-content;
    max-width: 100%;
    background: transparent !important;
    padding: 8px 0px;
    margin-top: 6px;
}

.booking-info {
    display: flex;
    align-items: center;
    gap: 14px;
}

.booking-info+.booking-info {
    margin-top: 10px;
}

.booking-icon {
    font-size: 21px !important;
    color: #606266 !important;
    width: 20px;
    text-align: center;
    flex-shrink: 0;
}

.booking-label {
    color: #909399 !important;
    font-size: 13px;
    margin-bottom: 2px;
}

.booking-value {
    color: #303133 !important;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.3;
}

/* Event Date */
.booking-date {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #303133;
    font-size: 14px;
    font-weight: 600;
    padding: 4px 0;
}

.booking-date i {
    font-size: 18px;
    color: #909399;
}

/* Check-in Section */
.check-in-section {
    margin-top: 8px;
}

.check-in-label {
    display: block;
    color: #909399;
    font-size: 11px;
    line-height: 1.5;
    margin-bottom: 6px;
}

.check-in-label i {
    margin-right: 4px;
}

/* Mobile Adjustments */
@media (max-width: 576px) {
    .booking-value {
        font-size: 14px;
    }

    .booking-date {
        font-size: 15px;
    }

    .check-in-section {
        width: 100%;
    }

    .check-in-section .el-select {
        max-width: 100%;
    }

    .booking-welcome {
        padding: 12px;
    }
}
</style>