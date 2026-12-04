package com.nongsan.repository;

import com.nongsan.entity.WithdrawalRequest;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface WithdrawalRequestRepository extends JpaRepository<WithdrawalRequest, Integer> {
    List<WithdrawalRequest> findByMaNDOrderByNgayYeuCauDesc(Integer maND);

    @Query("SELECT y FROM WithdrawalRequest y LEFT JOIN FETCH y.nguoiDung ORDER BY y.ngayYeuCau DESC")
    List<WithdrawalRequest> findAllWithNguoiDungOrderByNgayYeuCauDesc();

    List<WithdrawalRequest> findAllByOrderByNgayYeuCauDesc();

    long countByTrangThai(Integer trangThai);
}
