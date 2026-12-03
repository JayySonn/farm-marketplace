package com.nongsan.repository;

import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.SellerApprovalStatus;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Optional;

@Repository
public interface NguoiDungRepository extends JpaRepository<NguoiDung, Integer> {
    Optional<NguoiDung> findByEmail(String email);
    Optional<NguoiDung> findBySoDienThoai(String soDienThoai);
    Optional<NguoiDung> findByEmailOrSoDienThoai(String email, String soDienThoai);
    boolean existsByEmail(String email);
    boolean existsByEmailAndMaNDNot(String email, Integer maND);
    boolean existsBySoDienThoai(String soDienThoai);
    List<NguoiDung> findByVaiTroAndSellerApprovalStatusAndDeletedFalseOrderByNgayTaoAsc(
            Integer vaiTro, SellerApprovalStatus sellerApprovalStatus);
    long countByVaiTroAndSellerApprovalStatusAndDeletedFalse(
            Integer vaiTro, SellerApprovalStatus sellerApprovalStatus);

    @Query(value = """
            SELECT u.MaND AS sellerId,
                   COALESCE(product_totals.productCount, 0) AS productCount,
                   COALESCE(order_totals.completedOrderCount, 0) AS completedOrderCount,
                   COALESCE(commission_totals.commissionTotal, 0) AS commissionTotal
            FROM nguoidung u
            LEFT JOIN (
                SELECT MaNongDan, COUNT(*) AS productCount
                FROM nongsan
                GROUP BY MaNongDan
            ) product_totals ON product_totals.MaNongDan = u.MaND
            LEFT JOIN (
                SELECT ns.MaNongDan, COUNT(DISTINCT dh.MaDH) AS completedOrderCount
                FROM donhang dh
                JOIN chitietdonhang ct ON ct.MaDH = dh.MaDH
                JOIN nongsan ns ON ns.MaNS = ct.MaNS
                WHERE dh.TrangThai = 3
                GROUP BY ns.MaNongDan
            ) order_totals ON order_totals.MaNongDan = u.MaND
            LEFT JOIN (
                SELECT ns.MaNongDan,
                       ROUND(SUM((ct.DonGia * ct.SoLuong + COALESCE(ct.`TienSànBù`, 0))
                           * COALESCE(dm.HoaHong, 0) / 100), 2) AS commissionTotal
                FROM donhang dh
                JOIN chitietdonhang ct ON ct.MaDH = dh.MaDH
                JOIN nongsan ns ON ns.MaNS = ct.MaNS
                JOIN danhmuc dm ON dm.MaDM = ns.MaDM
                WHERE dh.TrangThai = 3
                GROUP BY ns.MaNongDan
            ) commission_totals ON commission_totals.MaNongDan = u.MaND
            WHERE u.VaiTro = 2
            """, nativeQuery = true)
    List<SellerStatisticsProjection> findSellerStatistics();
}
